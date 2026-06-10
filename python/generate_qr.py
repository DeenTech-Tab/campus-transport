import qrcode
import os
import sys
import json
import mysql.connector
from PIL import Image, ImageDraw, ImageFont
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import A4
from reportlab.lib.units import cm

# Database config
DB_CONFIG = {
    'host':     'localhost',
    'user':     'root',
    'password': '',
    'database': 'campus_transport'
}

QR_OUTPUT_DIR = os.path.join(os.path.dirname(__file__), '..', 'assets', 'qrcodes')

def ensure_dir():
    os.makedirs(QR_OUTPUT_DIR, exist_ok=True)

def get_db():
    return mysql.connector.connect(**DB_CONFIG)

def generate_qr_for_staff(staff_id):
    """Generate QR code image for a staff member"""
    ensure_dir()

    conn   = get_db()
    cursor = conn.cursor(dictionary=True)
    cursor.execute("SELECT * FROM staff WHERE staff_id = %s", (staff_id,))
    staff  = cursor.fetchone()
    cursor.close()
    conn.close()

    if not staff:
        print(json.dumps({'success': False, 'error': f'Staff {staff_id} not found'}))
        return

    # Generate QR code
    qr = qrcode.QRCode(
        version=1,
        error_correction=qrcode.constants.ERROR_CORRECT_H,
        box_size=10,
        border=4
    )
    qr.add_data(staff['staff_id'])
    qr.make(fit=True)

    qr_img = qr.make_image(fill_color='#1a1714', back_color='white')

    # Create ID card image
    card_width, card_height = 400, 250
    card = Image.new('RGB', (card_width, card_height), color='#0f0d0b')
    draw = ImageDraw.Draw(card)

    # Gold border
    draw.rectangle([2, 2, card_width-3, card_height-3], outline='#c9a84c', width=3)

    # Paste QR code
    qr_img = qr_img.resize((160, 160))
    card.paste(qr_img, (220, 45))

    # Text
    try:
        font_big   = ImageFont.truetype("arial.ttf", 16)
        font_small = ImageFont.truetype("arial.ttf", 12)
        font_tiny  = ImageFont.truetype("arial.ttf", 10)
    except:
        font_big   = ImageFont.load_default()
        font_small = ImageFont.load_default()
        font_tiny  = ImageFont.load_default()

    draw.text((20, 20),  "CAMPUS TRANSPORT",       fill='#c9a84c', font=font_big)
    draw.text((20, 50),  staff['full_name'],        fill='white',   font=font_small)
    draw.text((20, 75),  f"ID: {staff['staff_id']}",fill='#e8c97a', font=font_small)
    draw.text((20, 100), staff['role'].replace('_',' ').title(), fill='#9a9080', font=font_small)
    draw.text((20, 125), staff.get('department',''), fill='#9a9080', font=font_tiny)
    draw.text((20, 200), "Scan QR to board bus",   fill='#6a6058', font=font_tiny)

    # Save card
    output_path = os.path.join(QR_OUTPUT_DIR, f"{staff['staff_id']}.png")
    card.save(output_path)

    # Update DB with qr_code path
    conn   = get_db()
    cursor = conn.cursor()
    cursor.execute("UPDATE staff SET qr_code = %s WHERE staff_id = %s",
                   (f"assets/qrcodes/{staff['staff_id']}.png", staff['staff_id']))
    conn.commit()
    cursor.close()
    conn.close()

    print(json.dumps({
        'success': True,
        'staff_id': staff['staff_id'],
        'name': staff['full_name'],
        'qr_path': output_path
    }))

def generate_all_qr():
    """Generate QR codes for all active staff"""
    conn   = get_db()
    cursor = conn.cursor(dictionary=True)
    cursor.execute("SELECT staff_id FROM staff WHERE status = 'active'")
    all_staff = cursor.fetchall()
    cursor.close()
    conn.close()

    results = []
    for s in all_staff:
        try:
            ensure_dir()
            conn   = get_db()
            cursor = conn.cursor(dictionary=True)
            cursor.execute("SELECT * FROM staff WHERE staff_id = %s", (s['staff_id'],))
            staff  = cursor.fetchone()
            cursor.close()
            conn.close()

            qr = qrcode.QRCode(version=1, error_correction=qrcode.constants.ERROR_CORRECT_H, box_size=10, border=4)
            qr.add_data(staff['staff_id'])
            qr.make(fit=True)
            qr_img = qr.make_image(fill_color='#1a1714', back_color='white')

            card_width, card_height = 400, 250
            card = Image.new('RGB', (card_width, card_height), color='#0f0d0b')
            draw = ImageDraw.Draw(card)
            draw.rectangle([2, 2, card_width-3, card_height-3], outline='#c9a84c', width=3)
            qr_img = qr_img.resize((160, 160))
            card.paste(qr_img, (220, 45))

            try:
                font_big   = ImageFont.truetype("arial.ttf", 16)
                font_small = ImageFont.truetype("arial.ttf", 12)
                font_tiny  = ImageFont.truetype("arial.ttf", 10)
            except:
                font_big = font_small = font_tiny = ImageFont.load_default()

            draw.text((20, 20),  "CAMPUS TRANSPORT",       fill='#c9a84c', font=font_big)
            draw.text((20, 50),  staff['full_name'],        fill='white',   font=font_small)
            draw.text((20, 75),  f"ID: {staff['staff_id']}",fill='#e8c97a', font=font_small)
            draw.text((20, 100), staff['role'].replace('_',' ').title(), fill='#9a9080', font=font_small)
            draw.text((20, 125), staff.get('department',''), fill='#9a9080', font=font_tiny)
            draw.text((20, 200), "Scan QR to board bus",   fill='#6a6058', font=font_tiny)

            output_path = os.path.join(QR_OUTPUT_DIR, f"{staff['staff_id']}.png")
            card.save(output_path)

            conn   = get_db()
            cursor = conn.cursor()
            cursor.execute("UPDATE staff SET qr_code = %s WHERE staff_id = %s",
                           (f"assets/qrcodes/{staff['staff_id']}.png", staff['staff_id']))
            conn.commit()
            cursor.close()
            conn.close()

            results.append({'staff_id': staff['staff_id'], 'status': 'done'})
        except Exception as e:
            results.append({'staff_id': s['staff_id'], 'status': f'error: {str(e)}'})

    print(json.dumps({'success': True, 'results': results}))

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'Usage: python generate_qr.py [staff_id|all]'}))
        sys.exit(1)

    arg = sys.argv[1]
    if arg == 'all':
        generate_all_qr()
    else:
        generate_qr_for_staff(arg)
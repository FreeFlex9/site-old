#!/usr/bin/env python3
"""
Script para criar mipmaps do logo FreeFlex em todas as densidades
"""
from PIL import Image
import os
import shutil

# Tamanhos para cada densidade (em pixels)
SIZES = {
    'mdpi': 48,
    'hdpi': 72,
    'xhdpi': 96,
    'xxhdpi': 144,
    'xxxhdpi': 192
}

# Caminhos
BASE_DIR = r"C:\Users\Ribus Marlon\Documents\Freeflex3"
LOGO_PATH = os.path.join(BASE_DIR, "freeflex_logo.png")
RES_DIR = os.path.join(BASE_DIR, "android_apps", "FreeflexNative", "app", "src", "main", "res")

def create_mipmaps():
    # Abrir imagem original
    if not os.path.exists(LOGO_PATH):
        print(f"Erro: {LOGO_PATH} não encontrado!")
        return
    
    img = Image.open(LOGO_PATH)
    
    # Criar versão quadrada (cortar para quadrado se necessário)
    width, height = img.size
    size = min(width, height)
    left = (width - size) // 2
    top = (height - size) // 2
    img_square = img.crop((left, top, left + size, top + size))
    
    # Criar versão round (com transparência)
    img_round = Image.new('RGBA', img_square.size, (0, 0, 0, 0))
    mask = Image.new('L', img_square.size, 0)
    from PIL import ImageDraw
    draw = ImageDraw.Draw(mask)
    draw.ellipse((0, 0, size, size), fill=255)
    img_round.paste(img_square, (0, 0), mask)
    
    # Criar mipmaps para cada densidade
    for density, target_size in SIZES.items():
        mipmap_dir = os.path.join(RES_DIR, f"mipmap-{density}")
        os.makedirs(mipmap_dir, exist_ok=True)
        
        # Redimensionar versão quadrada
        img_resized = img_square.resize((target_size, target_size), Image.Resampling.LANCZOS)
        img_resized.save(os.path.join(mipmap_dir, "ic_launcher.png"), "PNG")
        
        # Redimensionar versão round
        img_round_resized = img_round.resize((target_size, target_size), Image.Resampling.LANCZOS)
        img_round_resized.save(os.path.join(mipmap_dir, "ic_launcher_round.png"), "PNG")
        
        print(f"Criado mipmap-{density}: {target_size}x{target_size}")
    
    print("Mipmaps criados com sucesso!")

if __name__ == "__main__":
    try:
        create_mipmaps()
    except ImportError:
        print("Erro: PIL (Pillow) não está instalado.")
        print("Instale com: pip install Pillow")
    except Exception as e:
        print(f"Erro: {e}")


"""
Script para criar mipmaps do logo FreeFlex em todas as densidades
"""
from PIL import Image
import os
import shutil

# Tamanhos para cada densidade (em pixels)
SIZES = {
    'mdpi': 48,
    'hdpi': 72,
    'xhdpi': 96,
    'xxhdpi': 144,
    'xxxhdpi': 192
}

# Caminhos
BASE_DIR = r"C:\Users\Ribus Marlon\Documents\Freeflex3"
LOGO_PATH = os.path.join(BASE_DIR, "freeflex_logo.png")
RES_DIR = os.path.join(BASE_DIR, "android_apps", "FreeflexNative", "app", "src", "main", "res")

def create_mipmaps():
    # Abrir imagem original
    if not os.path.exists(LOGO_PATH):
        print(f"Erro: {LOGO_PATH} não encontrado!")
        return
    
    img = Image.open(LOGO_PATH)
    
    # Criar versão quadrada (cortar para quadrado se necessário)
    width, height = img.size
    size = min(width, height)
    left = (width - size) // 2
    top = (height - size) // 2
    img_square = img.crop((left, top, left + size, top + size))
    
    # Criar versão round (com transparência)
    img_round = Image.new('RGBA', img_square.size, (0, 0, 0, 0))
    mask = Image.new('L', img_square.size, 0)
    from PIL import ImageDraw
    draw = ImageDraw.Draw(mask)
    draw.ellipse((0, 0, size, size), fill=255)
    img_round.paste(img_square, (0, 0), mask)
    
    # Criar mipmaps para cada densidade
    for density, target_size in SIZES.items():
        mipmap_dir = os.path.join(RES_DIR, f"mipmap-{density}")
        os.makedirs(mipmap_dir, exist_ok=True)
        
        # Redimensionar versão quadrada
        img_resized = img_square.resize((target_size, target_size), Image.Resampling.LANCZOS)
        img_resized.save(os.path.join(mipmap_dir, "ic_launcher.png"), "PNG")
        
        # Redimensionar versão round
        img_round_resized = img_round.resize((target_size, target_size), Image.Resampling.LANCZOS)
        img_round_resized.save(os.path.join(mipmap_dir, "ic_launcher_round.png"), "PNG")
        
        print(f"Criado mipmap-{density}: {target_size}x{target_size}")
    
    print("Mipmaps criados com sucesso!")

if __name__ == "__main__":
    try:
        create_mipmaps()
    except ImportError:
        print("Erro: PIL (Pillow) não está instalado.")
        print("Instale com: pip install Pillow")
    except Exception as e:
        print(f"Erro: {e}")






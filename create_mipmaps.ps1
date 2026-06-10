# Script PowerShell para criar mipmaps do logo FreeFlex
Add-Type -AssemblyName System.Drawing

$baseDir = "C:\Users\Ribus Marlon\Documents\Freeflex3"
$logoPath = Join-Path $baseDir "freeflex_logo.png"
$resDir = Join-Path $baseDir "android_apps\FreeflexNative\app\src\main\res"

# Tamanhos para cada densidade
$sizes = @{
    'mdpi' = 48
    'hdpi' = 72
    'xhdpi' = 96
    'xxhdpi' = 144
    'xxxhdpi' = 192
}

if (-not (Test-Path $logoPath)) {
    Write-Host "Erro: Logo não encontrado em $logoPath" -ForegroundColor Red
    exit 1
}

# Carregar imagem original
$original = [System.Drawing.Image]::FromFile($logoPath)
$width = $original.Width
$height = $original.Height
$size = [Math]::Min($width, $height)

# Criar versão quadrada
$bitmapSquare = New-Object System.Drawing.Bitmap($size, $size)
$graphicsSquare = [System.Drawing.Graphics]::FromImage($bitmapSquare)
$graphicsSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$graphicsSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$graphicsSquare.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

$offsetX = [int](($width - $size) / 2)
$offsetY = [int](($height - $size) / 2)
# Copiar região central da imagem original para criar versão quadrada
$srcRect = New-Object System.Drawing.Rectangle($offsetX, $offsetY, $size, $size)
$destRect = New-Object System.Drawing.Rectangle(0, 0, $size, $size)
$graphicsSquare.DrawImage($original, $destRect, $srcRect, [System.Drawing.GraphicsUnit]::Pixel)
$graphicsSquare.Dispose()

# Criar versão round (com máscara circular)
function Create-RoundImage {
    param([System.Drawing.Bitmap]$source)
    $size = $source.Width
    $round = New-Object System.Drawing.Bitmap($size, $size)
    $graphics = [System.Drawing.Graphics]::FromImage($round)
    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $graphics.Clear([System.Drawing.Color]::Transparent)
    
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $path.AddEllipse(0, 0, $size, $size)
    $graphics.SetClip($path)
    $graphics.DrawImage($source, 0, 0, $size, $size)
    
    $graphics.Dispose()
    return $round
}

$bitmapRound = Create-RoundImage -source $bitmapSquare

# Criar mipmaps para cada densidade
foreach ($density in $sizes.Keys) {
    $targetSize = $sizes[$density]
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    
    if (-not (Test-Path $mipmapDir)) {
        New-Item -ItemType Directory -Path $mipmapDir | Out-Null
    }
    
    # Redimensionar versão quadrada
    $resizedSquare = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $graphics = [System.Drawing.Graphics]::FromImage($resizedSquare)
    $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $graphics.DrawImage($bitmapSquare, 0, 0, $targetSize, $targetSize)
    $graphics.Dispose()
    $resizedSquare.Save((Join-Path $mipmapDir "ic_launcher.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedSquare.Dispose()
    
    # Redimensionar versão round
    $resizedRound = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $graphics = [System.Drawing.Graphics]::FromImage($resizedRound)
    $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $graphics.DrawImage($bitmapRound, 0, 0, $targetSize, $targetSize)
    $graphics.Dispose()
    $resizedRound.Save((Join-Path $mipmapDir "ic_launcher_round.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedRound.Dispose()
    
    Write-Host "Criado mipmap-$density : ${targetSize}x${targetSize}" -ForegroundColor Green
}

# Limpar recursos
$bitmapSquare.Dispose()
$bitmapRound.Dispose()
$original.Dispose()

Write-Host "Mipmaps criados com sucesso!" -ForegroundColor Green





$baseDir = "C:\Users\Ribus Marlon\Documents\Freeflex3"
$logoPath = Join-Path $baseDir "freeflex_logo.png"
$resDir = Join-Path $baseDir "android_apps\FreeflexNative\app\src\main\res"

# Tamanhos para cada densidade
$sizes = @{
    'mdpi' = 48
    'hdpi' = 72
    'xhdpi' = 96
    'xxhdpi' = 144
    'xxxhdpi' = 192
}

if (-not (Test-Path $logoPath)) {
    Write-Host "Erro: Logo não encontrado em $logoPath" -ForegroundColor Red
    exit 1
}

# Carregar imagem original
$original = [System.Drawing.Image]::FromFile($logoPath)
$width = $original.Width
$height = $original.Height
$size = [Math]::Min($width, $height)

# Criar versão quadrada
$bitmapSquare = New-Object System.Drawing.Bitmap($size, $size)
$graphicsSquare = [System.Drawing.Graphics]::FromImage($bitmapSquare)
$graphicsSquare.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$graphicsSquare.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$graphicsSquare.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

$offsetX = [int](($width - $size) / 2)
$offsetY = [int](($height - $size) / 2)
# Copiar região central da imagem original para criar versão quadrada
$srcRect = New-Object System.Drawing.Rectangle($offsetX, $offsetY, $size, $size)
$destRect = New-Object System.Drawing.Rectangle(0, 0, $size, $size)
$graphicsSquare.DrawImage($original, $destRect, $srcRect, [System.Drawing.GraphicsUnit]::Pixel)
$graphicsSquare.Dispose()

# Criar versão round (com máscara circular)
function Create-RoundImage {
    param([System.Drawing.Bitmap]$source)
    $size = $source.Width
    $round = New-Object System.Drawing.Bitmap($size, $size)
    $graphics = [System.Drawing.Graphics]::FromImage($round)
    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $graphics.Clear([System.Drawing.Color]::Transparent)
    
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $path.AddEllipse(0, 0, $size, $size)
    $graphics.SetClip($path)
    $graphics.DrawImage($source, 0, 0, $size, $size)
    
    $graphics.Dispose()
    return $round
}

$bitmapRound = Create-RoundImage -source $bitmapSquare

# Criar mipmaps para cada densidade
foreach ($density in $sizes.Keys) {
    $targetSize = $sizes[$density]
    $mipmapDir = Join-Path $resDir "mipmap-$density"
    
    if (-not (Test-Path $mipmapDir)) {
        New-Item -ItemType Directory -Path $mipmapDir | Out-Null
    }
    
    # Redimensionar versão quadrada
    $resizedSquare = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $graphics = [System.Drawing.Graphics]::FromImage($resizedSquare)
    $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $graphics.DrawImage($bitmapSquare, 0, 0, $targetSize, $targetSize)
    $graphics.Dispose()
    $resizedSquare.Save((Join-Path $mipmapDir "ic_launcher.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedSquare.Dispose()
    
    # Redimensionar versão round
    $resizedRound = New-Object System.Drawing.Bitmap($targetSize, $targetSize)
    $graphics = [System.Drawing.Graphics]::FromImage($resizedRound)
    $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $graphics.DrawImage($bitmapRound, 0, 0, $targetSize, $targetSize)
    $graphics.Dispose()
    $resizedRound.Save((Join-Path $mipmapDir "ic_launcher_round.png"), [System.Drawing.Imaging.ImageFormat]::Png)
    $resizedRound.Dispose()
    
    Write-Host "Criado mipmap-$density : ${targetSize}x${targetSize}" -ForegroundColor Green
}

# Limpar recursos
$bitmapSquare.Dispose()
$bitmapRound.Dispose()
$original.Dispose()

Write-Host "Mipmaps criados com sucesso!" -ForegroundColor Green


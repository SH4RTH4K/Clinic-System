const MAX_DIMENSION_PX = 1024;
const DIRECT_MAX_BYTES = 800 * 1024;
const MAX_HARD_BYTES = 5 * 1024 * 1024;
const JPEG_QUALITY = 0.86;
const SUPPORTED_WEB_MIME_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

function readFileAsDataUrl(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result || ''));
        reader.onerror = () => reject(new Error('Failed to read the selected image file.'));
        reader.readAsDataURL(file);
    });
}

function loadBitmapOrImage(file) {
    return new Promise((resolve, reject) => {
        const objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(objectUrl);
            resolve(img);
        };
        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('UNSUPPORTED_OR_CORRUPT_IMAGE'));
        };
        img.src = objectUrl;
    });
}

/**
 * Normalize a captured or uploaded image File into a compact web-safe File + DataURL preview.
 * Downscales large mobile camera photos (>1024px or >800KB) to JPEG so previews stay instant
 * and uploads comfortably satisfy server validation and shared hosting limits.
 *
 * @returns {Promise<{ file: File, previewUrl: string, sizeLabel: string }>}
 */
export async function normalizePatientImageFile(rawFile) {
    if (!rawFile) {
        throw new Error('No image file was selected.');
    }

    const mime = String(rawFile.type || '').toLowerCase();
    const isHeic = mime.includes('heic') || mime.includes('heif') || /\.(heic|heif)$/i.test(rawFile.name || '');

    let decodedImage;
    try {
        decodedImage = await loadBitmapOrImage(rawFile);
    } catch {
        if (isHeic) {
            throw new Error('HEIC/HEIF photos are not supported directly by this browser. Please use Live Webcam, upload JPG/PNG/WEBP, or switch your phone camera format to Most Compatible (JPEG).');
        }
        throw new Error('This image could not be previewed or decoded. Please choose a valid JPG, PNG, or WEBP photo.');
    }

    const naturalWidth = decodedImage.naturalWidth || decodedImage.width || 0;
    const naturalHeight = decodedImage.naturalHeight || decodedImage.height || 0;

    if (naturalWidth <= 0 || naturalHeight <= 0) {
        throw new Error('The selected image has invalid dimensions.');
    }

    const isSupportedWebMime = SUPPORTED_WEB_MIME_TYPES.includes(mime);
    const needsResize = naturalWidth > MAX_DIMENSION_PX || naturalHeight > MAX_DIMENSION_PX;
    const needsCompress = rawFile.size > DIRECT_MAX_BYTES || !isSupportedWebMime;

    if (!needsResize && !needsCompress && rawFile.size <= MAX_HARD_BYTES) {
        const previewUrl = await readFileAsDataUrl(rawFile);
        return {
            file: rawFile,
            previewUrl,
            sizeLabel: `${Math.max(1, Math.round(rawFile.size / 1024))} KB`,
        };
    }

    const scale = Math.min(1, MAX_DIMENSION_PX / Math.max(naturalWidth, naturalHeight));
    const targetWidth = Math.max(1, Math.round(naturalWidth * scale));
    const targetHeight = Math.max(1, Math.round(naturalHeight * scale));

    const canvas = document.createElement('canvas');
    canvas.width = targetWidth;
    canvas.height = targetHeight;

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        throw new Error('Canvas image processing is unavailable in this browser.');
    }

    // Fill clean white background before drawing so PNG transparency converts cleanly to JPEG
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, targetWidth, targetHeight);
    ctx.drawImage(decodedImage, 0, 0, targetWidth, targetHeight);

    const previewUrl = canvas.toDataURL('image/jpeg', JPEG_QUALITY);
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY));

    if (!blob) {
        throw new Error('Could not encode normalized photo. Please try a smaller JPG or PNG image.');
    }

    if (blob.size > MAX_HARD_BYTES) {
        throw new Error('Processed photo still exceeds the 5 MB limit. Please capture a closer or lower-resolution photo.');
    }

    const baseName = (rawFile.name || 'patient-photo').replace(/\.[^.]+$/, '');
    const normalizedFile = new File([blob], `${baseName}.jpg`, {
        type: 'image/jpeg',
        lastModified: Date.now(),
    });

    return {
        file: normalizedFile,
        previewUrl,
        sizeLabel: `${Math.max(1, Math.round(normalizedFile.size / 1024))} KB`,
    };
}

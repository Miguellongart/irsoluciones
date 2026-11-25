// Procesa las tipografías con Vite para poder precargarlas desde el layout (Vite::asset).
import.meta.glob('../fonts/*.woff2');

/**
 * Achica y convierte una foto a JPEG en el navegador antes de subirla.
 * - Reduce fotos de 5-10 MB a ~300-600 KB (clave con datos móviles).
 * - Convierte HEIC del iPhone a JPEG cuando el navegador puede decodificarlo (Safari).
 * Si no se puede procesar, devuelve el archivo original y el servidor lo valida.
 */
window.irsCompressImage = async function (file, maxSide = 1600, quality = 0.82) {
    if (!file.type.startsWith('image/') && !/\.(heic|heif)$/i.test(file.name)) {
        return file;
    }

    try {
        const bitmap = await loadImage(file);
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

        if (!blob || (blob.size >= file.size && file.type === 'image/jpeg')) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

        return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
    } catch (error) {
        return file;
    }
};

async function loadImage(file) {
    if ('createImageBitmap' in window) {
        try {
            return await createImageBitmap(file, { imageOrientation: 'from-image' });
        } catch (error) {
            // Safari antiguo: probamos con <img>.
        }
    }

    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = (error) => {
            URL.revokeObjectURL(url);
            reject(error);
        };
        img.src = url;
    });
}

/**
 * Mide los clics en botones de WhatsApp como «contacto» (solo si hay analítica configurada).
 */
document.addEventListener('click', (event) => {
    if (event.target.closest?.('a[href*="wa.me"]')) {
        window.irsTrack?.('contact');
    }
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

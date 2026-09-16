// Kép kompresszió Canvas API-val feltöltés előtt
// Használat: const compressedFile = await compressImage(originalFile, { maxWidth: 1200, quality: 0.85 });

async function compressImage(file, options = {}) {
    const { maxWidth = 1920, maxHeight = 1080, quality = 0.85 } = options;

    // Nem kép vagy WebP/GIF: visszaadjuk az eredetit
    if (!file.type.startsWith('image/') || file.type === 'image/gif') return file;

    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                let { width, height } = img;

                // Arányos átméretezés
                if (width > maxWidth || height > maxHeight) {
                    const ratio = Math.min(maxWidth / width, maxHeight / height);
                    width = Math.round(width * ratio);
                    height = Math.round(height * ratio);
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);

                canvas.toBlob((blob) => {
                    if (!blob || blob.size >= file.size) {
                        // Ha a tömörített nagyobb, az eredetit adjuk vissza
                        resolve(file);
                        return;
                    }
                    const outputType = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                    const ext = outputType === 'image/png' ? 'png' : 'jpg';
                    const name = file.name.replace(/\.[^.]+$/, '.' + ext);
                    resolve(new File([blob], name, { type: outputType }));
                }, file.type === 'image/png' ? 'image/png' : 'image/jpeg', quality);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

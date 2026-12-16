/**
 * Makes a large photo smaller in the browser before Livewire uploads it, so a
 * phone photo also gets through on a server with a low PHP upload limit (2 MB
 * by default), and sends faster on mobile data.
 *
 * Only a convenience. The server never relies on it: every picture is checked
 * and reduced again there (App\Pictures\PictureStore). Whatever goes wrong
 * here, the original file is sent as chosen.
 */
(function () {
    'use strict';

    if (window.zooneonePictureShrink) {
        return; // wire:navigate runs page scripts again
    }
    window.zooneonePictureShrink = true;

    const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    const LARGE = 1.5 * 1024 * 1024; // smaller files go as they are
    const TARGET = 1.9 * 1024 * 1024; // under PHP's default 2 MB
    const LONG_SIDE = 2400; // the largest the server keeps (documents)
    const SHORT_SIDE = 900; // never under a field's minimum size
    const QUALITIES = [0.88, 0.78, 0.66];

    // Old browsers draw a phone photo sideways and the new file would no
    // longer say so; there the server must get the original.
    const supported = window.CSS && CSS.supports('image-orientation', 'from-image')
        && 'DataTransfer' in window && HTMLCanvasElement.prototype.toBlob;

    function load(file) {
        return new Promise(function (resolve, reject) {
            const image = new Image();
            const url = URL.createObjectURL(file);
            image.onload = function () { resolve({ image: image, url: url }); };
            image.onerror = function () { URL.revokeObjectURL(url); reject(new Error('unreadable')); };
            image.src = url;
        });
    }

    function encode(canvas, type, quality) {
        return new Promise(function (resolve) { canvas.toBlob(resolve, type, quality); });
    }

    async function shrink(file) {
        if (TYPES.indexOf(file.type) === -1 || file.size <= LARGE) {
            return file;
        }

        let loaded = null;

        try {
            loaded = await load(file);
            const width = loaded.image.naturalWidth;
            const height = loaded.image.naturalHeight;
            const scale = Math.min(1, Math.max(LONG_SIDE / Math.max(width, height), SHORT_SIDE / Math.min(width, height)));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(width * scale);
            canvas.height = Math.round(height * scale);
            canvas.getContext('2d').drawImage(loaded.image, 0, 0, canvas.width, canvas.height);

            let best = null;
            for (const quality of QUALITIES) {
                const blob = await encode(canvas, file.type, quality);
                // A browser that cannot write this type gives a PNG instead.
                if (!blob || blob.type !== file.type) {
                    break;
                }
                best = blob;
                if (blob.size <= TARGET || file.type === 'image/png') {
                    break; // quality changes nothing in a PNG
                }
            }
            canvas.width = canvas.height = 0; // frees the memory on phones

            return best && best.size < file.size ? new File([best], file.name, { type: file.type }) : file;
        } catch (e) {
            return file;
        } finally {
            if (loaded) {
                URL.revokeObjectURL(loaded.url);
            }
        }
    }

    // Capture phase on the document: runs before Livewire's own listener.
    document.addEventListener('change', async function (event) {
        const input = event.target;

        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !supported) {
            return;
        }

        if (input.zooneoneShrunk) {
            input.zooneoneShrunk = false;
            return; // our own event below: Livewire takes it from here
        }

        const files = Array.from(input.files || []);

        if (!files.some(function (file) { return TYPES.indexOf(file.type) !== -1 && file.size > LARGE; })) {
            return;
        }

        event.stopImmediatePropagation();

        // The form cannot be saved before the file has been handed over.
        const buttons = input.form
            ? Array.from(input.form.querySelectorAll('button[type="submit"]')).filter(function (b) { return !b.disabled; })
            : [];
        buttons.forEach(function (button) { button.disabled = true; });

        try {
            const picked = new DataTransfer();
            for (const file of files) {
                picked.items.add(await shrink(file));
            }
            input.files = picked.files;
        } catch (e) {
            // The originals are still in the input.
        } finally {
            buttons.forEach(function (button) { button.disabled = false; });
            input.zooneoneShrunk = true;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }, true);
})();

const navy = '#0b2039';
const cyan = '#43d4f5';

async function loadImage(url) {
    if (!url) return null;
    const image = new Image();
    image.crossOrigin = 'anonymous';
    image.src = url;
    try {
        await image.decode();
        return image;
    } catch {
        return null;
    }
}

function label(ctx, value, y, size, color, weight = 700, width = 916) {
    ctx.textAlign = 'center';
    ctx.fillStyle = color;
    ctx.font = weight + ' ' + size + 'px "Plus Jakarta Sans", sans-serif';
    ctx.fillText(value, ctx.canvas.width / 2, y, width);
}

function roundedRectPath(ctx, x, y, width, height, radius) {
    const r = Math.min(radius, width / 2, height / 2);
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + width - r, y);
    ctx.arcTo(x + width, y, x + width, y + r, r);
    ctx.lineTo(x + width, y + height - r);
    ctx.arcTo(x + width, y + height, x + width - r, y + height, r);
    ctx.lineTo(x + r, y + height);
    ctx.arcTo(x, y + height, x, y + height - r, r);
    ctx.lineTo(x, y + r);
    ctx.arcTo(x, y, x + r, y, r);
    ctx.closePath();
}

function drawFront(canvas, mark, avatar, name, username) {
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#f8fbff';
    ctx.fillRect(0, 0, 1024, 1440);
    ctx.fillStyle = navy;
    ctx.beginPath();
    ctx.moveTo(0, 0);
    ctx.lineTo(1024, 0);
    ctx.lineTo(1024, 478);
    ctx.quadraticCurveTo(512, 660, 0, 478);
    ctx.fill();
    ctx.strokeStyle = cyan;
    ctx.lineWidth = 16;
    ctx.stroke();
    if (mark) ctx.drawImage(mark, 274, 179, 100, 100);
    ctx.fillStyle = '#ffffff';
    ctx.font = '800 81px "Plus Jakarta Sans", sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('JUNOVA', 397, 261);

    ctx.save();
    const portraitX = 270;
    const portraitY = 343;
    const portraitSize = 484;
    roundedRectPath(ctx, portraitX, portraitY, portraitSize, portraitSize, 76);
    ctx.fillStyle = '#d8f3fa';
    ctx.fill();
    ctx.strokeStyle = '#fff';
    ctx.lineWidth = 28;
    ctx.stroke();
    ctx.clip();
    if (avatar) {
        const side = Math.min(avatar.naturalWidth, avatar.naturalHeight);
        ctx.drawImage(avatar, (avatar.naturalWidth - side) / 2, (avatar.naturalHeight - side) / 2,
            side, side, portraitX, portraitY, portraitSize, portraitSize);
    } else {
        const words = name.split(/\s+/);
        const initials = words[0][0] + (words.length > 1 ? words.at(-1)[0] : '');
        label(ctx, initials.toUpperCase(), 660, 204, '#075e78');
    }
    ctx.restore();

    const words = name.split(/\s+/);
    ctx.font = '800 82px "Plus Jakarta Sans", sans-serif';
    if (words.length > 1 && ctx.measureText(name).width > 916) {
        const splits = words.slice(1).map((_, i) => [words.slice(0, i + 1).join(' '), words.slice(i + 1).join(' ')]);
        const difference = ([a, b]) => Math.abs(ctx.measureText(a).width - ctx.measureText(b).width);
        const [top, bottom] = splits.sort((a, b) => difference(a) - difference(b))[0];
        label(ctx, top, 950, 78, navy, 800);
        label(ctx, bottom, 1045, 78, navy, 800);
    } else {
        label(ctx, name, 1002, 82, navy, 800);
    }
    if (username) label(ctx, '@' + username, 1156, 66, '#006681');
    ctx.fillStyle = '#ceddea';
    ctx.fillRect(100, 1230, 824, 4);
    label(ctx, 'JUSE Consultoría Integral', 1340, 48, '#415871');
}

function drawBrand(back, mark) {
    const ctx = back.getContext('2d');
    ctx.fillStyle = navy;
    ctx.fillRect(0, 0, 1024, 1440);
    ctx.fillStyle = '#163350';
    for (let i = -1440; i < 1024; i += 80) {
        ctx.beginPath();
        ctx.moveTo(i, 0);
        ctx.lineTo(i + 1440, 1440);
        ctx.lineTo(i + 1445, 1440);
        ctx.lineTo(i + 5, 0);
        ctx.fill();
    }
    if (mark) ctx.drawImage(mark, 262, 332, 500, 500);
    label(ctx, 'JUNOVA', 998, 128, '#fff', 800);
    label(ctx, 'JUSE Consultoría Integral', 1112, 54, cyan);

    const strap = document.createElement('canvas');
    strap.width = 192;
    strap.height = 640;
    const band = strap.getContext('2d');
    band.fillStyle = navy;
    band.fillRect(0, 0, 192, 640);
    band.fillStyle = cyan;
    for (const x of [9, 176]) band.fillRect(x, 0, 7, 640);
    band.translate(192, 0);
    band.rotate(Math.PI / 2);
    if (mark) band.drawImage(mark, 36, 40, 112, 112);
    band.font = '800 102px "Plus Jakarta Sans", sans-serif';
    band.fillStyle = '#fff';
    band.fillText('JUNOVA', 178, 133, 430);
    return strap;
}

export async function initPass(root) {
    const front = root.querySelector('[data-front]');
    const back = root.querySelector('[data-back]');
    const stage = root.querySelector('.junova-pass__stage');
    const preview = document.querySelector('[data-avatar-preview]');
    const { name, username, avatar, mark: markUrl } = root.dataset;
    const [mark] = await Promise.all([loadImage(markUrl), document.fonts.ready]);
    const strap = drawBrand(back, mark);
    let lanyard;
    let revision = 0;

    async function updatePortrait() {
        const current = ++revision;
        const portrait = await loadImage(preview.querySelector('img')?.src || avatar);
        if (current !== revision) return;
        drawFront(front, mark, portrait, name, username);
        lanyard?.repaint();
    }
    preview.addEventListener('portraitchange', updatePortrait);
    await updatePortrait();

    root.querySelector('[data-flip]').addEventListener('click', () => {
        if (lanyard) return lanyard.flip();
        front.hidden = !front.hidden;
        back.hidden = !front.hidden;
    });

    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    function stop() {
        lanyard?.dispose();
        lanyard = null;
        root.classList.remove('is-live');
    }
    async function start() {
        if (motion.matches || lanyard) return;
        try {
            const { mountLanyard } = await import('./profile-lanyard');
            if (motion.matches || lanyard) return;
            lanyard = mountLanyard(stage, front, back, strap);
            if (lanyard) root.classList.add('is-live');
        } catch (error) {
            console.warn('Se usará el carnet estático.', error);
        }
    }
    stage.addEventListener('webglcontextlost', stop, true);
    motion.addEventListener('change', () => motion.matches ? stop() : start());
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', start);
    await start();
}

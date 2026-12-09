{{--
    Compartir accesos de un alumno o docente.
    Uso: cualquier contenedor con data-cred='@json($datos)' y dentro botones
    data-cred-accion="whatsapp|teams|imagen|menu". Funciona también en filas cargadas por AJAX.
--}}
@once
<style>
    .cred-btns { display:flex; flex-wrap:wrap; gap:6px; }
    .cred-btn {
        display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:6px 12px;
        border-radius:8px; border:1px solid var(--border); background:var(--surface2); color:var(--text);
        font:500 12px 'Inter',sans-serif; cursor:pointer; white-space:nowrap; transition:all .2s;
    }
    /* Mismos tonos que los botones de acciones del SIC */
    .cred-btn.wa    { background:#f0fdf4; color:#16a34a; border-color:#bbf7d0; }
    .cred-btn.teams { background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe; }
    .cred-btn.img   { background:#fff0f0; color:#dc2626; border-color:#fecaca; }
    .cred-btn.wa:hover    { background:#16a34a; color:#fff; }
    .cred-btn.teams:hover { background:#1d4ed8; color:#fff; }
    .cred-btn.img:hover   { background:#dc2626; color:#fff; }
    .cred-btn.ok { background:#16a34a !important; border-color:#16a34a !important; color:#fff !important; }

    .cred-modal { position:fixed; inset:0; z-index:2800; display:none; align-items:center; justify-content:center; padding:20px; background:rgba(0,0,0,.6); }
    .cred-modal.abierto { display:flex; }
    .cred-caja { width:min(540px,100%); max-height:92vh; display:flex; flex-direction:column; overflow:hidden; background:#fff; border-radius:12px; }
    .cred-caja header { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:18px 24px 12px; }
    .cred-caja header h3 { margin:0; font:600 18px 'Bricolage Grotesque',sans-serif; color:var(--text); }
    .cred-cerrar { background:none; border:none; font-size:20px; cursor:pointer; color:#666; }
    .cred-cuerpo { padding:4px 24px 24px; overflow-y:auto; }
    .cred-cuerpo pre { margin:0 0 14px; padding:12px; border-radius:8px; background:var(--surface2); border:1px solid var(--border); font:12.5px/1.55 ui-monospace,Consolas,monospace; white-space:pre-wrap; overflow-wrap:anywhere; }
    .cred-cuerpo img { display:block; width:100%; height:auto; border-radius:8px; border:1px solid var(--border); margin-bottom:14px; }
    .cred-aviso { margin:0 0 12px; font-size:13px; color:var(--text-muted); }
    .cred-toast { position:fixed; left:50%; bottom:22px; transform:translateX(-50%) translateY(20px); z-index:3000; max-width:92vw; padding:11px 18px; border-radius:999px; background:#181311; color:#fff; font-size:13px; font-weight:600; opacity:0; pointer-events:none; transition:opacity .2s, transform .2s; text-align:center; }
    .cred-toast.visible { opacity:1; transform:translateX(-50%) translateY(0); }
    @media (max-width:600px) {
        .cred-modal { align-items:flex-end; padding:0; }
        .cred-caja { width:100%; max-height:92vh; max-height:92dvh; border-radius:18px 18px 0 0; }
        .cred-caja header { padding:12px 12px 8px 16px; }
        .cred-cerrar { flex:none; width:44px; height:44px; }
        .cred-cuerpo { padding:4px 16px calc(20px + env(safe-area-inset-bottom)); overscroll-behavior:contain; }
        .cred-cuerpo .cred-btn { flex:1 1 100%; min-height:46px; }
        .cred-cuerpo > .btn { display:flex; justify-content:center; min-height:44px; }
    }
</style>

<div class="cred-modal" id="cred-modal" role="dialog" aria-modal="true" aria-labelledby="cred-titulo">
    <div class="cred-caja">
        <header>
            <h3 id="cred-titulo">Compartir accesos</h3>
            <button type="button" class="cred-cerrar" data-cred-cerrar aria-label="Cerrar">✕</button>
        </header>
        <div class="cred-cuerpo" id="cred-cuerpo"></div>
    </div>
</div>
<div class="cred-toast" id="cred-toast" role="status" aria-live="polite"></div>

<script>
window.SicCred = (function () {
    const LINK = 'https://si.macmillaneducacion.com/';
    const LOGO = @json(asset('images/logo-formato-entrega.png'));

    const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

    // "Secundaria — Español: 1°A, 1°B"
    function lineasClases(d) {
        const lineas = [];
        (d.clases || []).forEach(n => {
            (n.materias || []).forEach(m => {
                const grupos = (m.clases || []).filter(c => c !== 'Sin grado').join(', ');
                const detalle = [m.materia, grupos].filter(Boolean).join(': ');
                lineas.push({ nivel: n.nivel, detalle });
            });
        });
        return lineas;
    }

    const tituloClases = d => d.tipo === 'Docente' ? 'Tus clases' : 'Tu clase';

    // WhatsApp: *negritas* y `código`
    function textoWhatsApp(d) {
        const t = ['*🔐 Accesos Solución Integral*', '', `Hola *${d.nombre}* 👋`];
        if (d.colegio) t.push(`🏫 *Colegio:* ${d.colegio}`);
        if (d.puestos?.length) t.push(`💼 *Puesto:* ${d.puestos.join(', ')}`);
        t.push('', `👤 *Usuario:* \`${d.usuario || '—'}\``, `🔑 *Contraseña:* \`${d.contrasena || '—'}\``, `🌐 *Ingresa aquí:* ${LINK}`);
        const clases = lineasClases(d);
        if (clases.length) {
            t.push('', `📚 *${tituloClases(d)}:*`);
            clases.forEach(c => t.push(`• *${c.nivel}*${c.detalle ? ' — ' + c.detalle : ''}`));
        }
        return t.join('\n');
    }

    // Texto con Markdown (respaldo cuando el destino no acepta formato enriquecido)
    function textoMarkdown(d) {
        return textoWhatsApp(d).replace(/\*([^*\n]+)\*/g, '**$1**');
    }

    // Teams / Outlook / correo: formato enriquecido (negritas y código reales)
    function htmlRico(d) {
        const codigo = v => `<code style="font-family:Consolas,monospace;background:#f2efe9;padding:2px 6px;border-radius:4px">${esc(v || '—')}</code>`;
        let h = `<div style="font-family:'Segoe UI',Arial,sans-serif;font-size:14px;color:#181311">`
              + `<p><b>🔐 Accesos Solución Integral</b></p><p>Hola <b>${esc(d.nombre)}</b> 👋<br>`
              + (d.colegio ? `🏫 <b>Colegio:</b> ${esc(d.colegio)}` : '')
              + (d.puestos?.length ? `<br>💼 <b>Puesto:</b> ${esc(d.puestos.join(', '))}` : '') + `</p>`
              + `<p>👤 <b>Usuario:</b> ${codigo(d.usuario)}<br>🔑 <b>Contraseña:</b> ${codigo(d.contrasena)}<br>`
              + `🌐 <b>Ingresa aquí:</b> <a href="${LINK}">${LINK}</a></p>`;
        const clases = lineasClases(d);
        if (clases.length) {
            h += `<p>📚 <b>${tituloClases(d)}:</b></p><ul>`
               + clases.map(c => `<li><b>${esc(c.nivel)}</b>${c.detalle ? ' — ' + esc(c.detalle) : ''}</li>`).join('')
               + `</ul>`;
        }
        return h + '</div>';
    }

    async function copiar(texto, html) {
        try {
            if (html && window.ClipboardItem) {
                await navigator.clipboard.write([new ClipboardItem({
                    'text/plain': new Blob([texto], { type: 'text/plain' }),
                    'text/html':  new Blob([html],  { type: 'text/html' }),
                })]);
            } else {
                await navigator.clipboard.writeText(texto);
            }
            return true;
        } catch (e) {
            // Respaldo para http o navegadores sin Clipboard API
            const area = document.createElement('textarea');
            area.value = texto; area.style.position = 'fixed'; area.style.opacity = '0';
            document.body.appendChild(area); area.select();
            const alCopiar = ev => {
                ev.clipboardData.setData('text/plain', texto);
                if (html) ev.clipboardData.setData('text/html', html);
                ev.preventDefault();
            };
            document.addEventListener('copy', alCopiar);
            let ok = false;
            try { ok = document.execCommand('copy'); } catch (x) {}
            document.removeEventListener('copy', alCopiar);
            area.remove();
            return ok;
        }
    }

    // ── Imagen ──────────────────────────────────────────────────────────
    const cargar = src => new Promise(res => {
        const img = new Image();
        img.onload = () => res(img);
        img.onerror = () => res(null);
        img.src = src;
    });

    function caja(ctx, x, y, w, h, r, color, borde) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
        ctx.fillStyle = color; ctx.fill();
        if (borde) { ctx.strokeStyle = borde; ctx.lineWidth = 2; ctx.stroke(); }
    }

    function partir(ctx, texto, ancho) {
        const lineas = [];
        let actual = '';
        String(texto).split(/\s+/).forEach(palabra => {
            const prueba = actual ? actual + ' ' + palabra : palabra;
            if (ctx.measureText(prueba).width <= ancho) { actual = prueba; return; }
            if (actual) lineas.push(actual);
            actual = palabra;
            while (ctx.measureText(actual).width > ancho && actual.length > 1) {
                let n = actual.length - 1;
                while (n > 1 && ctx.measureText(actual.slice(0, n)).width > ancho) n--;
                lineas.push(actual.slice(0, n));
                actual = actual.slice(n);
            }
        });
        if (actual) lineas.push(actual);
        return lineas;
    }

    // Reduce la letra hasta que el valor quepa completo (usuario y contraseña no se cortan)
    function ajustar(ctx, texto, ancho, tam, fuente) {
        do { ctx.font = `700 ${tam}px ${fuente}`; tam -= 2; } while (ctx.measureText(texto).width > ancho && tam > 16);
    }

    async function dibujar(d) {
        const logo = await cargar(LOGO);   // PNG sin fondo, el mismo del formato de entrega
        if (document.fonts) { try { await document.fonts.ready; } catch (e) {} }

        // Mismo orden que el formato de entrega: logo y colegio, franja roja, tablas de encabezado oscuro
        const ROJO = '#DA0920', CARBON = '#3A3939', GRIS = '#6F6E70', LINEA = '#E3E3E5', SUAVE = '#F6F6F7';
        const W = 1080, M = 56, ANCHO = W - M * 2;
        const TEXTO = "'Segoe UI', 'Inter', Arial, sans-serif", MONO = "Consolas, 'Courier New', monospace";
        const lienzo = document.createElement('canvas');
        const ctx = lienzo.getContext('2d');
        const fuente = (peso, tam, familia = TEXTO) => { ctx.font = `${peso} ${tam}px ${familia}`; };

        fuente(700, 34);
        const colegio = d.colegio ? partir(ctx, d.colegio, ANCHO - 330) : [];
        fuente(700, 46);
        const nombre = partir(ctx, d.nombre || '—', ANCHO);
        const correo = d.correo && d.correo !== d.usuario ? d.correo : '';
        fuente(700, 24);
        const puestos = d.puestos?.length ? partir(ctx, d.puestos.join('  ·  '), ANCHO) : [];

        // Clases: una tabla Nivel · Materia · Grados y grupos
        // El alumno no tiene materias: su tabla es solo Nivel · Grado y grupo
        const conMateria = d.tipo === 'Docente';
        const columnas = [{ x: M + 20, w: 185 }, { x: M + 225, w: 300 },
            conMateria ? { x: M + 545, w: ANCHO - 565 } : { x: M + 225, w: ANCHO - 245 }];
        const filas = [];
        (d.clases || []).forEach(n => {
            (n.materias || []).forEach((m, i) => {
                const grupos = (m.clases || []).filter(c => c !== 'Sin grado').join(', ');
                fuente(700, 23);
                const materia = conMateria ? partir(ctx, m.materia || '—', columnas[1].w) : [];
                fuente(400, 23);
                const lista = partir(ctx, grupos || '—', columnas[2].w);
                filas.push({ nivel: i === 0 ? n.nivel : '', materia, lista, alto: 24 + Math.max(materia.length, lista.length) * 31 });
            });
        });
        const MAX = 30;
        const recortadas = filas.length - MAX;
        if (recortadas > 0) filas.length = MAX;

        const altoCabeza = Math.max(178, 74 + colegio.length * 42 + 44);
        const altoAcceso = 54 + 2 * 92;
        const altoClases = filas.length ? 62 + 54 + filas.reduce((t, f) => t + f.alto, 0) + (recortadas > 0 ? 44 : 0) : 0;
        const H = altoCabeza + 12 + 46 + nombre.length * 54 + (correo ? 36 : 0) + puestos.length * 34 + 30 + altoAcceso + (altoClases ? altoClases + 12 : 0) + 40 + 140;
        lienzo.width = W; lienzo.height = H;

        ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, W, H);
        ctx.textBaseline = 'alphabetic';

        // Encabezado blanco: logo a la izquierda, colegio a la derecha
        if (logo) {
            const w = 270, h = logo.height * w / logo.width;
            ctx.drawImage(logo, M - 10, (altoCabeza - h) / 2, w, h);
        }
        ctx.textAlign = 'right';
        let yt = (altoCabeza - (colegio.length * 42 + 36)) / 2 + 32;
        ctx.fillStyle = CARBON; fuente(700, 34);
        colegio.forEach(l => { ctx.fillText(l, W - M, yt); yt += 42; });
        ctx.fillStyle = ROJO; fuente(400, 25);
        ctx.fillText(d.tipo === 'Docente' ? 'Accesos de docente' : 'Accesos de alumno', W - M, yt);
        ctx.textAlign = 'left';
        ctx.fillStyle = ROJO; ctx.fillRect(0, altoCabeza, W, 12);

        // Persona: nombre y, discreto, su correo
        let y = altoCabeza + 12 + 46;
        ctx.fillStyle = CARBON; fuente(700, 46);
        nombre.forEach(l => { y += 28; ctx.fillText(l, M, y); y += 26; });
        if (correo) {
            ctx.fillStyle = '#9A9794'; fuente(400, 22);
            ctx.fillText(correo, M, y + 16, ANCHO); y += 36;
        }
        ctx.fillStyle = ROJO; fuente(700, 24);
        puestos.forEach(l => { ctx.fillText(l, M, y + 20); y += 34; });
        y += 30;

        const barra = (titulos, alto = 54) => {
            ctx.fillStyle = CARBON; ctx.fillRect(M, y, ANCHO, alto);
            ctx.fillStyle = '#ffffff'; fuente(700, 21);
            titulos.forEach(([texto, x]) => ctx.fillText(texto, x, y + 35));
            y += alto;
        };
        const raya = (yr, color = LINEA, grosor = 2) => { ctx.fillStyle = color; ctx.fillRect(M, yr - grosor, ANCHO, grosor); };

        // Datos de acceso
        barra([['Datos de acceso', M + 20]]);
        [['Usuario', d.usuario || 'Sin usuario MEE'], ['Contraseña', d.contrasena || '—']].forEach(([rotulo, valor], i) => {
            ctx.fillStyle = SUAVE; ctx.fillRect(M, y, 225, 92);
            ctx.fillStyle = GRIS; fuente(700, 23); ctx.fillText(rotulo, M + 20, y + 55);
            ctx.fillStyle = CARBON; ajustar(ctx, valor, ANCHO - 285, 38, MONO); ctx.fillText(valor, M + 250, y + 58);
            y += 92;
            raya(y, i ? ROJO : LINEA, i ? 4 : 2);
        });

        if (filas.length) {
            y += 62 + 12;
            ctx.fillStyle = CARBON; fuente(700, 28); ctx.fillText(tituloClases(d), M, y - 22);
            barra(conMateria
                ? [['Nivel', columnas[0].x], ['Materia', columnas[1].x], ['Grados y grupos', columnas[2].x]]
                : [['Nivel', columnas[0].x], ['Grado y grupo', columnas[2].x]]);
            filas.forEach((f, i) => {
                if (f.nivel && i) raya(y + 1, '#9C9C9E', 2);
                ctx.fillStyle = ROJO; fuente(700, 23); ctx.fillText(f.nivel, columnas[0].x, y + 38);
                ctx.fillStyle = CARBON; fuente(700, 23);
                f.materia.forEach((l, n) => ctx.fillText(l, columnas[1].x, y + 38 + n * 31));
                fuente(400, 23);
                f.lista.forEach((l, n) => ctx.fillText(l, columnas[2].x, y + 38 + n * 31));
                y += f.alto;
                raya(y);
            });
            if (recortadas > 0) {
                ctx.fillStyle = GRIS; fuente(400, 22); ctx.fillText(`… y ${recortadas} materias más`, M + 20, y + 31); y += 44;
            }
            raya(y, ROJO, 4);
        }

        // Pie con el enlace
        ctx.fillStyle = CARBON; ctx.fillRect(0, H - 140, W, 140);
        ctx.fillStyle = ROJO; ctx.fillRect(0, H - 140, W, 8);
        ctx.textAlign = 'center';
        ctx.fillStyle = '#D9D8D8'; fuente(400, 23); ctx.fillText('Ingresa a tu plataforma Solución Integral en', W / 2, H - 82);
        ctx.fillStyle = '#ffffff'; fuente(700, 33); ctx.fillText(LINK, W / 2, H - 36);
        ctx.textAlign = 'left';

        return lienzo;
    }

    // ── Interfaz ────────────────────────────────────────────────────────
    let temporizador = null;
    function aviso(mensaje) {
        const t = document.getElementById('cred-toast');
        t.textContent = mensaje; t.classList.add('visible');
        clearTimeout(temporizador);
        temporizador = setTimeout(() => t.classList.remove('visible'), 3200);
    }

    function marcar(boton) {
        if (!boton) return;
        boton.classList.add('ok');
        setTimeout(() => boton.classList.remove('ok'), 1500);
    }

    const modal = () => document.getElementById('cred-modal');
    function abrir(titulo, html) {
        document.getElementById('cred-titulo').textContent = titulo;
        document.getElementById('cred-cuerpo').innerHTML = html;
        modal().classList.add('abierto');
    }
    function cerrar() { modal().classList.remove('abierto'); }

    const botones = () => `<div class="cred-btns">
        <button type="button" class="cred-btn wa" data-cred-accion="whatsapp">💬 Copiar para WhatsApp</button>
        <button type="button" class="cred-btn teams" data-cred-accion="teams">👥 Copiar para Teams / Correo</button>
        <button type="button" class="cred-btn img" data-cred-accion="imagen">🖼️ Copiar imagen</button>
    </div>`;

    function menu(d) {
        abrir('Compartir accesos — ' + d.nombre,
            `<div data-cred="${esc(JSON.stringify(d))}"><p class="cred-aviso">Así se verá en WhatsApp:</p><pre>${esc(textoWhatsApp(d))}</pre>${botones()}</div>`);
    }

    async function imagen(d, boton) {
        const lienzoListo = dibujar(d);
        const blob = lienzoListo.then(c => new Promise((res, rej) => c.toBlob(b => b ? res(b) : rej(new Error('sin imagen')), 'image/png')));
        let copiada = false;
        try {
            // La promesa se entrega de inmediato para que Safari no pierda el permiso del clic
            await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
            copiada = true;
        } catch (e) { console.warn(e); }

        try {
            const url = (await lienzoListo).toDataURL('image/png');
            const archivo = 'accesos-' + (d.nombre || 'usuario').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/gi, '-').toLowerCase() + '.png';
            abrir(copiada ? '✅ Imagen copiada' : 'Imagen de accesos',
                `<p class="cred-aviso">${window.matchMedia('(pointer: coarse)').matches
                    ? (copiada ? 'Ya está copiada: mantén presionado en el chat y toca Pegar.' : 'Tu celular no permitió copiarla. Mantén presionada la imagen o descárgala.')
                    : (copiada ? 'Ya está en tu portapapeles: pégala con Ctrl + V.' : 'Tu navegador no permitió copiarla. Descárgala o haz clic derecho → Copiar imagen.')}</p>
                 <img src="${url}" alt="Accesos de ${esc(d.nombre)}">
                 <a class="btn btn-primary btn-sm" href="${url}" download="${esc(archivo)}">⬇ Descargar imagen</a>`);
            if (copiada) marcar(boton);
        } catch (e) {
            console.error(e);
            aviso('No se pudo generar la imagen.');
        }
    }

    document.addEventListener('click', async e => {
        if (e.target === modal() || e.target.closest('[data-cred-cerrar]')) { cerrar(); return; }
        const boton = e.target.closest('[data-cred-accion]');
        if (!boton) return;
        const fuente = boton.closest('[data-cred]');
        if (!fuente) return;
        const d = JSON.parse(fuente.dataset.cred);
        const accion = boton.dataset.credAccion;

        if (accion === 'menu') return menu(d);
        if (accion === 'imagen') return imagen(d, boton);

        const ok = accion === 'whatsapp'
            ? await copiar(textoWhatsApp(d))
            : await copiar(textoMarkdown(d), htmlRico(d));
        if (ok) marcar(boton);
        aviso(ok ? (accion === 'whatsapp' ? 'Copiado para WhatsApp ✓' : 'Copiado para Teams / Correo ✓') : 'No se pudo copiar.');
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrar(); });

    return { textoWhatsApp, textoMarkdown, htmlRico, copiar, dibujar, aviso, botones, esc, LINK };
})();
</script>
@endonce

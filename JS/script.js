document.addEventListener('DOMContentLoaded', () => {
    const hamburguesa = document.getElementById('hamburguesa');
    const navmenu = document.querySelector('.navmenu');
    const navLinks = document.querySelectorAll('.navmenu a');
    const formContacto = document.getElementById('formContacto');
    const btnCurriculum = document.getElementById('btnCurriculum');
    const dialogoCurriculum = document.getElementById('dialogoCurriculum');
    const cerrarCurriculum = dialogoCurriculum.querySelector('.curriculum-cerrar');
    btnCurriculum.addEventListener('click', () => {
        dialogoCurriculum.showModal();
    });

    cerrarCurriculum.addEventListener('click', () => {
        dialogoCurriculum.close();
    });

    dialogoCurriculum.addEventListener('click', (event) => {
        if (event.target === dialogoCurriculum) {
            dialogoCurriculum.close();
        }
    });

    // 1. abrir y cerrar el menu al hacer click en el boton hamburguesa
    hamburguesa.addEventListener('click', () => {
        const isOpen = hamburguesa.classList.toggle('active');
        navmenu.classList.toggle('active', isOpen);
        hamburguesa.setAttribute('aria-expanded', String(isOpen));
        hamburguesa.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
    })

    // 2 cerrar el menu cuando el usuario haga click en cualquier enlace
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            hamburguesa.classList.remove('active');
            navmenu.classList.remove('active');
            hamburguesa.setAttribute('aria-expanded', 'false');
            hamburguesa.setAttribute('aria-label', 'Abrir menú');
        })
    })

// 3 (opcional) cerrar el menu al hacer click fuera de la navegacion
document.addEventListener('click', (e) => {
    if (!hamburguesa.contains(e.target) && !navmenu.contains(e.target)) {
        hamburguesa.classList.remove('active');
        navmenu.classList.remove('active');
        hamburguesa.setAttribute('aria-expanded', 'false');
        hamburguesa.setAttribute('aria-label', 'Abrir menú');
    }
})

    formContacto.addEventListener('submit', async (e) => {
        e.preventDefault();

        const datos = new FormData(formContacto);
        const botonEnviar = formContacto.querySelector('button[type="submit"]');
        const estadoEnvio = document.getElementById('estadoEnvio');
        const payload = {
            name: String(datos.get('nombre') || '').trim(),
            email: String(datos.get('correo') || '').trim(),
            _subject: String(datos.get('asunto') || '').trim(),
            message: String(datos.get('mensaje') || '').trim()
        };

        botonEnviar.disabled = true;
        estadoEnvio.textContent = 'Enviando mensaje...';
        estadoEnvio.dataset.tipo = 'enviando';

        try {
            const respuesta = await fetch('https://formsubmit.co/ajax/250020078@upve.edu.mx', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const resultado = await respuesta.json();

            if (!respuesta.ok || String(resultado.success).toLowerCase() !== 'true') {
                throw new Error(resultado.message || 'El servicio de correo rechazó el mensaje.');
            }

            formContacto.reset();
            estadoEnvio.textContent = 'Mensaje enviado correctamente. ¡Gracias por escribirme!';
            estadoEnvio.dataset.tipo = 'exito';
        } catch (error) {
            console.error('No se pudo enviar el mensaje de contacto:', error);
            estadoEnvio.textContent = 'No se pudo enviar el mensaje. Inténtalo de nuevo más tarde.';
            estadoEnvio.dataset.tipo = 'error';
        } finally {
            botonEnviar.disabled = false;
        }
    });

})
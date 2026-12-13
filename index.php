<?php
require_once __DIR__ . '/Php/auth.php';
iniciarSesionAplicacion();

$usuarioActual = obtenerUsuarioAutenticado($pdo);
$esAdministrador = $usuarioActual && $usuarioActual['rol'] === 'admin';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$curriculumVersion = filemtime(__DIR__ . DIRECTORY_SEPARATOR . 'Imagenes' . DIRECTORY_SEPARATOR . 'curriculum.png');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portafolio web</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
    <header class="navbar">

        <!-- Logo -->
        <a href="#" class="logo">RC<span>Gael</span></a>

        <!-- Lista de navegacion -->
         <ul class="navmenu" id="nav-menu">
            <li><a href="#inicio">Inicio</a></li>
            <li><a href="#sobremi">Sobre Mi</a></li>
            <li><a href="#Actividad">Actividades</a></li>
            <li><a href="#Habilidades">Habilidades</a></li>
            <li><a href="#Contacto">Contacto</a></li>
            <?php if ($esAdministrador): ?>
                <li><a href="admin.php">Admin</a></li>
            <?php endif; ?>

         </ul>
         <div class="nav-actions">
            <?php if ($usuarioActual): ?>
                <span class="auth-saludo">Hola, <?= htmlspecialchars($usuarioActual['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                <form class="auth-logout-form" action="Php/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="auth-button auth-logout">Cerrar sesión</button>
                </form>
            <?php else: ?>
                <a class="auth-button" href="Php/login.php">Iniciar sesión</a>
            <?php endif; ?>
            <button class="hamburguesa" id="hamburguesa" type="button" aria-label="Abrir menú" aria-expanded="false">H</button>
         </div>
    </header>
    <main>
        <section id="inicio" class="inicio">
            <div class="inicio-contenido"> 
                <p class="inicio-etiqueta"> portafolio personal </p>
                <h1>Hola, soy <span>Gael</h1>
                <p class="inicio-texto">Estudiante de ingenieria en tecnologias de la informacion e innovacion digital y me interesa base de datos, programacion y desarrolo de aplicaciones moviles, en este espacio comparto proyectos, actividadess y todo lo que voy aprendiendo en el camino.</p>
                <button type="button" class="btn-inicio" id="btnCurriculum" aria-haspopup="dialog" aria-controls="dialogoCurriculum">Currículum</button>
                <div class="inicio-redes">
                    <a href="https://www.instagram.com/who_is_alonso_?srtk=MTl3OHN5ZHQyNWw3bQ==" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                        <svg class="icono-red" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2" />
                            <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2" />
                            <circle cx="17.5" cy="6.8" r="1.2" fill="currentColor" />
                        </svg>
                        <span>Instagram</span>
                    </a>
                    <a href="https://www.facebook.com/share/1A8i4ykApD/" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                        <svg class="icono-red" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M14 21v-8h2.7l.4-3H14V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H8v3h2.6v8H14Z" fill="currentColor" />
                        </svg>
                        <span>Facebook</span>
                    </a>
                    <a href="" target="_blank" rel="noopener noreferrer" aria-label="X">
                        <svg class="icono-red" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.6 5.6 22H2.4l7.3-8.4L1.8 2h6.5l4.5 6.8L18.9 2Zm-1.1 18h1.7L7.3 3.9H5.5L17.8 20Z" fill="currentColor" />
                        </svg>
                        <span>X</span>
                    </a>
                </div>

            </div>

            <div class="iniciofoto">
                <img src="Imagenes/foto-inicio.jpeg?v=20261204" alt="Foto de perfil" class="foto-perfil">
                <span class="icono-flotante icono-codigo" aria-hidden="true">&lt;/&gt;</span>
                <span class="icono-flotante icono-datos" aria-hidden="true">DB</span>
                <span class="icono-flotante icono-llaves" aria-hidden="true">{ }</span>
                <span class="icono-flotante icono-pixel" aria-hidden="true">67</span>
            </div>

        </section>
        <section id="sobremi" class="sobremi">
            <h2>Sobre Mi</h2>
            
            <p>Hola, soy mi nombre es Gael Rentería, vivo en el Rafael Buenla, Angostura. Tengo 19 años, Actualmente estudio Tecnologias de la Información e Innovación Digital en la Universidad Politecnica del Valle del Evora, Me gusta jugar videojuegos y salir a caminar con mi perro </p>
        </section>
        <section id="Actividad" class="Actividad">
            <h2>Actividades</h2>
            <p>En esta sección puedes consultar mis actividades.</p>
            <div class="actividades-tarjetas">
                <article class="tarjeta-actividad">
                    
                    <h3>Base de datos</h3>
                    <img src="Imagenes/imagen-bd.jpg" alt="img base de datos" class="Imagen-BD">
                    <p>Diseño y organización de bases de datos para administrar información.</p>
                    <a class="btn-descargar" href="Php/descargar.php?archivo=base-de-datos">Descargar</a>
                </article>
                <article class="tarjeta-actividad">
                    
                    <h3>Programación</h3>
                    <img src="Imagenes/imagen programacion.jpg" alt="img base de programación" class="Imagen-programacion">
                    <p>Prácticas de programación para desarrollar soluciones y fortalecer mis habilidades.</p>
                    <a class="btn-descargar" href="Php/descargar.php?archivo=programacion">Descargar</a>
                </article>
                <article class="tarjeta-actividad">
                    
                    <h3>Aplicaciones móviles</h3>
                    <img src="Imagenes/logo android.png" alt="img base de android" class="Imagen-android">
                    <p>Exploración del desarrollo de aplicaciones móviles y sus herramientas.</p>
                    <a class="btn-descargar" href="Php/descargar.php?archivo=aplicaciones-moviles">Descargar</a>
                </article>
                <article class="tarjeta-actividad">
                    
                    <h3>Aplicaciones web</h3>
                    <img src="Imagenes/imagen app web.png" alt="img app web" class="Imagen-web">
                    <p>Diseño y desarrollo de aplicaciones web para resolver necesidades digitales.</p>
                    <a class="btn-descargar" href="Php/descargar.php?archivo=aplicaciones-web">Descargar</a>
                </article>
            </div>
        </section>
        <section class="Habilidades" id="Habilidades">
            <h2>Habilidades</h2>
            <div class="habilidades-tarjetas">
                <div class="habilidades-tarjeta">
                    <div class="habilidades-grupo">
                        <h3>Desarrollo Web</h3>
                        <div class="habilidad">
                            <div class="habilidad-info">
                                <span>HTML</span>
                                <span>75%</span>
                            </div>
                            <div class="barra">
                                <div class="barra-relleno" style="width: 75%"></div>
                            </div>
                        </div>
                        <div class="habilidad">
                            <div class="habilidad-info">
                                <span>CSS</span>
                                <span>70%</span>
                            </div>
                            <div class="barra">
                                <div class="barra-relleno" style="width: 70%"></div>
                            </div>
                        </div>
                        <div class="habilidad">
                            <div class="habilidad-info">
                                <span>JavaScript Moderno</span>
                                <span>70%</span>
                            </div>
                            <div class="barra">
                                <div class="barra-relleno" style="width: 70%"></div>
                            </div>
                        </div>
                        
                            </div>
                        </div>
                    </div>
                </div>
                <div class="habilidades-tarjeta habilidades-blandas">
                    <h3>Habilidades blandas</h3>
                    <p>Competencias que ayudan a colaborar y afrontar nuevos retos:</p>
                    <div class="habilidad">
                        <div class="habilidad-info">
                            <span>Comunicación</span>
                            <span>60%</span>
                        </div>
                        <div class="barra">
                            <div class="barra-relleno" style="width: 60%"></div>
                        </div>
                    </div>
                    <div class="habilidad">
                        <div class="habilidad-info">
                            <span>Trabajo en equipo</span>
                            <span>80%</span>
                        </div>
                        <div class="barra">
                            <div class="barra-relleno" style="width: 80%"></div>
                        </div>
                    </div>
                    <div class="habilidad">
                        <div class="habilidad-info">
                            <span>Responsabilidad</span>
                            <span>90%</span>
                        </div>
                        <div class="barra">
                            <div class="barra-relleno" style="width: 90%"></div>
                        </div>
                    </div>
                    <div class="habilidad">
                        <div class="habilidad-info">
                            <span>Adaptabilidad</span>
                            <span>80%</span>
                        </div>
                        <div class="barra">
                            <div class="barra-relleno" style="width: 80%"></div>
                        </div>
                    </div>
                    <div class="habilidad">
                        <div class="habilidad-info">
                            <span>Pensamiento crítico</span>
                            <span>85%</span>
                        </div>
                        <div class="barra">
                            <div class="barra-relleno" style="width: 85%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section id="Contacto" class="Contacto">
            <h2>Contacto</h2>
            <p>Si quieres colaborar conmigo o hablar sobre proyectos, aquí tienes mis medios de contacto.</p>
            <div class="contacto-tarjetas">
                <article class="tarjeta-contacto">
                    <div class="contacto-seccion">
                        <div class="contacto-titulo">
                            <span class="contacto-icono" aria-hidden="true">📍</span>
                            <h3>Ubicación</h3>
                        </div>
                        <p class="contacto-valor">Rafael Buelna, Angostura, Sinaloa.</p>
                    </div>
                    <div class="contacto-seccion">
                        <div class="contacto-titulo">
                            <span class="contacto-icono" aria-hidden="true">📞</span>
                            <h3>Teléfono</h3>
                        </div>
                        <div class="contacto-dato">
                            <a href="tel:6971161907">6971161907</a>
                        </div>
                    </div>
                    <div class="contacto-seccion">
                        <div class="contacto-titulo">
                            <span class="contacto-icono" aria-hidden="true">✉</span>
                            <h3>Correo electrónico</h3>
                        </div>
                        <div class="contacto-dato">
                            <a href="mailto:250020078@upve.edu.mx">250020078@upve.edu.mx</a>
                        </div>
                    </div>
                    <div class="contacto-seccion">
                        <div class="contacto-titulo">
                            <span class="contacto-icono" aria-hidden="true">◎</span>
                            <h3>Redes sociales</h3>
                        </div>
                        <div class="inicio-redes">
                            <a href="https://www.instagram.com/who_is_alonso_?srtk=MTl3OHN5ZHQyNWw3bQ==" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                                <svg class="icono-red" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2" />
                                    <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2" />
                                    <circle cx="17.5" cy="6.8" r="1.2" fill="currentColor" />
                                </svg>
                                <span>Instagram</span>
                            </a>
                            <a href="https://www.facebook.com/share/1A8i4ykApD/" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                                <svg class="icono-red" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M14 21v-8h2.7l.4-3H14V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H8v3h2.6v8H14Z" fill="currentColor" />
                                </svg>
                                <span>Facebook</span>
                            </a>
                            <a href="" target="_blank" rel="noopener noreferrer" aria-label="X">
                                <svg class="icono-red" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.6 5.6 22H2.4l7.3-8.4L1.8 2h6.5l4.5 6.8L18.9 2Zm-1.1 18h1.7L7.3 3.9H5.5L17.8 20Z" fill="currentColor" />
                                </svg>
                                <span>X</span>
                            </a>
                        </div>
                    </div>
                </article>
                <section class="tarjeta-form" aria-labelledby="titulo-form-contacto">
                    <h3 id="titulo-form-contacto">Escríbeme</h3>
                    <form id="formContacto">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" placeholder="Ej. Gael Renteria" required>

                        <label for="correo">Correo</label>
                        <input type="email" id="correo" name="correo" placeholder="Ej. gael@gmail.com" required>

                        <label for="asunto">Asunto</label>
                        <input type="text" id="asunto" name="asunto" placeholder="Ej. Reunión presencial" required>

                        <label for="mensaje">Mensaje</label>
                        <textarea id="mensaje" name="mensaje" rows="5" placeholder="Escribe tu mensaje." required></textarea>

                        <button type="submit" class="btn-enviar">
                            Enviar mensaje
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                                <path fill="currentColor" d="M2 21l21-9L2 3v7l15 2-15 2z"/>
                            </svg>
                        </button>
                        <p id="estadoEnvio" class="estado-envio" role="status" aria-live="polite" aria-atomic="true"></p>
                    </form>
                </section>
            </div>
        </section>
        
    </main>
    <dialog class="dialogo-curriculum" id="dialogoCurriculum" aria-labelledby="titulo-curriculum">
        <div class="curriculum-modal">
            <div class="curriculum-modal-encabezado">
                <h2 id="titulo-curriculum">Mi currículum</h2>
                <button type="button" class="curriculum-cerrar" aria-label="Cerrar currículum">×</button>
            </div>
            <img class="imagen-curriculum" src="Imagenes/curriculum.png?v=<?= $curriculumVersion ?>" alt="Imagen del currículum de Gael Rentería">
            <a class="btn-descargar curriculum-descargar" href="Php/descargar.php?archivo=curriculum&amp;v=<?= $curriculumVersion ?>">Descargar imagen</a>
        </div>
    </dialog>

    <script src="JS/script.js"></script>

    <footer class="footer">
        <div class="footer-grid">
            <section class="footer-col" aria-labelledby="footer-acerca">
                <a href="#inicio" class="brand" aria-label="Gael Rentería, ir al inicio">RC<span>Gael</span></a>
                <h3 id="footer-acerca">Sobre mí</h3>
                <p>Estudiante de Ingeniería en Tecnologías de la Información e Innovación Digital. Me interesan la programación, las bases de datos y el desarrollo de aplicaciones.</p>
                <div class="social" aria-label="Redes sociales">
                    <a href="https://www.instagram.com/who_is_alonso_?srtk=MTl3OHN5ZHQyNWw3bQ==" aria-label="Instagram" target="_blank" rel="noopener noreferrer">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7.8 2h8.4A5.8 5.8 0 0 1 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8A5.8 5.8 0 0 1 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm-.2 2A3.6 3.6 0 0 0 4 7.6v8.8A3.6 3.6 0 0 0 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6A3.6 3.6 0 0 0 16.4 4H7.6zm9.7 1.5a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>
                    </a>
                    <a href="https://www.facebook.com/share/1A8i4ykApD/" aria-label="Facebook" target="_blank" rel="noopener noreferrer">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.5 1.6-1.5h1.7V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4.1 1.5-4.1 4.2v2.3H7.5V14h2.8v8h3.2z"/></svg>
                    </a>
                </div>
            </section>

            <nav class="footer-col" aria-labelledby="footer-navegacion">
                <h3 id="footer-navegacion">Navegación</h3>
                <ul>
                    <li><a href="#inicio">Inicio</a></li>
                    <li><a href="#sobremi">Sobre mí</a></li>
                    <li><a href="#Actividad">Actividades</a></li>
                    <li><a href="#Habilidades">Habilidades</a></li>
                    <li><a href="#Contacto">Contacto</a></li>
                </ul>
            </nav>

            <section class="footer-col" aria-labelledby="footer-contacto">
                <h3 id="footer-contacto">Contacto</h3>
                <div class="ubicacion-card">
                    <p class="location-text">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
                        Rafael Buelna, Angostura, Sinaloa
                    </p>
                    <iframe
                        class="mapa-ubicacion"
                        src="https://www.google.com/maps?q=Rafael+Buelna,+Angostura,+Sinaloa&output=embed"
                        loading="lazy"
                        title="Mapa de Rafael Buelna, Angostura, Sinaloa">
                    </iframe>
                    <a class="ubicacion-enlace" href="https://www.google.com/maps/search/?api=1&query=Rafael+Buelna%2C+Angostura%2C+Sinaloa" target="_blank" rel="noopener noreferrer">Ver en Google Maps</a>
                </div>
                <p><a href="mailto:250020078@upve.edu.mx">250020078@upve.edu.mx</a></p>
            </section>
        </div>

        <div class="footer-bottom">
            <p>© 2026 Gael Rentería. Todos los derechos reservados.</p>
            <a href="#inicio" class="back-top">Volver al inicio <span aria-hidden="true">↑</span></a>
        </div>
    </footer>
</body>
</html>
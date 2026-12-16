# Fotografías del Hero

Copia en esta carpeta las fotografías que quieras mostrar en el carrusel de la
portada de Caudete Se Mueve:

`sites/caudete-se-mueve/assets/hero-carousel/`

El controlador `app/Http/Controllers/PublicSite/HomeController.php` publica
únicamente los nombres incluidos en su lista `HERO_CAROUSEL_IMAGES`. Para
añadir o retirar una fotografía, actualiza esa lista y despliega también el
archivo correspondiente. Esta lista explícita evita que reaparezcan archivos
antiguos que aún puedan quedar en el servidor después de una actualización.
El controlador ignora los archivos ausentes, corruptos o con un formato que no
coincida con su extensión.

El texto alternativo se obtiene del nombre del archivo: usa nombres breves y
descriptivos y sin espacios ni caracteres especiales, por ejemplo
`taller-bicicletas.jpg` o `voluntariado-caudete.webp`.

Se recomiendan imágenes de al menos 1200 px en su lado más largo. Las fotos y
collages mantienen su proporción dentro del marco, así que se pueden usar
formatos horizontales, verticales o cuadrados sin recortes agresivos. Para
cargas más rápidas, optimiza las imágenes antes de copiarlas y prefiere WebP
cuando esté disponible.

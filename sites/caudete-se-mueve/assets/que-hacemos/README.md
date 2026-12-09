# Imágenes de «Qué hacemos»

Esta carpeta contiene los recursos gráficos que se muestran en la página
«Qué hacemos» de Caudete Se Mueve. Las vistas los sirven desde
`assets/que-hacemos/` mediante `$site->asset(...)`.

## Imágenes utilizadas actualmente

- **Imagen introductoria:** `Collage de voluntariado y ayuda comunitaria.png`.
- **Área 01 · Ayuda humanitaria:** `Collage de voluntariado y ayuda humanitaria.png`.
- **Área 02 · Acción social local:** `Collage de logística solidaria y voluntariado.png`.
- **Área 03 · Movilidad y economía circular:** `caudete-bicicletas.png`.
- **Área 04 · Educación y sensibilización:** `caudete-taller-infatil-jardineria.png`.
- **Área 05 · Paz y derechos humanos:** `cauedete-refugiados.png`.
- **Área 06 · Dinamización cultural y comunitaria:** `caudete-voluntariado-comunitario.png`.

Los nombres se escriben aquí tal como están en disco; algunas grafías poco
habituales forman parte de los nombres actuales y deben coincidir exactamente
con las rutas de `resources/views/public/pages/show.blade.php`.

## Mantenimiento

- Para sustituir una imagen, copia el nuevo archivo en esta carpeta y actualiza
  la ruta, el texto alternativo y el pie de foto del área correspondiente en
  `resources/views/public/pages/show.blade.php`.
- Para añadir una imagen, guarda el archivo aquí y referencia su ruta relativa,
  por ejemplo `$site->asset('que-hacemos/nombre-descriptivo.webp')`.
- Usa nombres descriptivos y formatos web optimizados. La vista conserva las
  proporciones de las imágenes; collages, fotografías horizontales y verticales
  pueden convivir.
- Comprueba que cada ruta referenciada existe y que el texto alternativo
  describe la imagen antes de publicar los cambios.

Los archivos de esta carpeta pertenecen a Caudete Se Mueve. No hace falta
subirlos al panel de administración.

<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\SiteController;
use App\Models\Post;
use App\Sites\Site;
use App\Sites\SiteManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;

/**
 * Portada de la web: las noticias más recientes y acceso a las páginas.
 */
class HomeController extends SiteController
{
    /**
     * Noticias que aparecen destacadas en la portada.
     */
    protected const HIGHLIGHTS = 4;

    /**
     * Only the current set is published; files left by an incremental deploy
     * must not reappear after their local names have been replaced.
     *
     * @var array<int, string>
     */
    private const HERO_CAROUSEL_IMAGES = [
        'campanya-bicicletas.png',
        'charla-insti.jpg',
        'Collage-solidario-carrusel.png',
        'mercadillo-solidario.jpg',
        'solidaridad-distribucion.png',
        'solifest.png',
        'taller-inf.jpg',
        'voluntariado-logistica.png',
    ];

    public function __invoke(SiteManager $sites): View
    {
        $site = $this->site($sites);
        $heroCarouselImages = $site->slug === 'caudete-se-mueve'
            ? $this->heroCarouselImages($site)
            : [];

        // La primera diapositiva también queda aleatoria desde la respuesta,
        // para poder priorizar su carga sin reemplazarla al iniciar el JS.
        shuffle($heroCarouselImages);

        return $this->view('public.home', $this->viewData($site, [
            'posts' => Post::query()->published()->limit(self::HIGHLIGHTS)->get(),
            'heroCarouselImages' => $heroCarouselImages,
        ]));
    }

    /**
     * Discover valid image files without maintaining a code-side image list.
     *
     * @return array<int, array{src: string, alt: string}>
     */
    private function heroCarouselImages(Site $site): array
    {
        $directory = $site->assetsPath().DIRECTORY_SEPARATOR.'hero-carousel';

        if (! File::isDirectory($directory)) {
            return [];
        }

        $images = [];
        $extensions = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];

        foreach (self::HERO_CAROUSEL_IMAGES as $filename) {
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (! isset($extensions[$extension])) {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$filename;

            if (! File::exists($path)) {
                continue;
            }

            // Extension checks alone would admit corrupt files and non-images.
            $imageInfo = @getimagesize($path);

            if ($imageInfo === false || ($imageInfo['mime'] ?? null) !== $extensions[$extension]) {
                continue;
            }

            $name = pathinfo($filename, PATHINFO_FILENAME);
            $alt = str($name)->replace(['-', '_'], ' ')->squish()->toString();

            $src = $site->asset('hero-carousel/'.$filename);

            if ($src === null) {
                continue;
            }

            $images[] = [
                'src' => $src,
                'alt' => $alt !== '' ? $alt : 'Fotografía de Caudete Se Mueve',
            ];
        }

        return $images;
    }
}

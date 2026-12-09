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

        foreach (File::files($directory) as $file) {
            $extension = strtolower($file->getExtension());

            if (! isset($extensions[$extension])) {
                continue;
            }

            // Extension checks alone would admit corrupt files and non-images.
            $imageInfo = @getimagesize($file->getPathname());

            if ($imageInfo === false || ($imageInfo['mime'] ?? null) !== $extensions[$extension]) {
                continue;
            }

            $name = pathinfo($file->getFilename(), PATHINFO_FILENAME);
            $alt = str($name)->replace(['-', '_'], ' ')->squish()->toString();

            $images[] = [
                'src' => asset('sites/'.$site->slug.'/assets/hero-carousel/'.$file->getFilename()),
                'alt' => $alt !== '' ? $alt : 'Fotografía de Caudete Se Mueve',
            ];
        }

        return $images;
    }
}

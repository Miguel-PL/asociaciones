<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Sites\Site;
use App\Sites\SiteManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La web pública se resuelve por dominio y solo muestra el contenido del
 * sitio que se está sirviendo.
 *
 * Las mismas rutas sirven las dos webs, así que estos tests comprueban sobre
 * todo la separación: que una asociación no llegue a ver nada de la otra ni
 * por una URL copiada de la otra.
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected SiteManager $sites;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sites = app(SiteManager::class);
    }

    /**
     * Fija el sitio activo para escribir contenido.
     *
     * Es como funciona el panel: el contenido se crea con un sitio ya elegido
     * y BelongsToSite le asigna site_id.
     */
    protected function activar(string $slug): void
    {
        $this->sites->set(Site::fromConfig($slug, ['name' => ucfirst($slug)]));
    }

    /**
     * Pide una URL como lo haría el dominio de esa web.
     *
     * IdentifySite resuelve el sitio en cada petición a partir del dominio. Si
     * se pide una ruta relativa, Symfony usa el host de APP_URL (localhost) y
     * todas las peticiones caerían en el sitio por defecto, así que aquí se
     * pide la URL completa: es lo que hace el navegador al entrar por el
     * dominio de cada asociación.
     */
    protected function visitar(string $slug, string $uri)
    {
        return $this->get("http://{$slug}.test{$uri}");
    }

    protected function noticia(string $titulo, array $atributos = []): Post
    {
        return Post::create([
            'title' => $titulo,
            'excerpt' => 'Entradilla de la noticia.',
            'body' => 'Cuerpo de la noticia.',
            'is_published' => true,
            'published_at' => now()->subDay(),
            ...$atributos,
        ]);
    }

    protected function pagina(string $titulo, array $atributos = []): Page
    {
        return Page::create([
            'title' => $titulo,
            'body' => 'Cuerpo de la página.',
            'is_published' => true,
            'published_at' => now()->subDay(),
            ...$atributos,
        ]);
    }

    public function test_the_home_page_renders_the_name_of_the_site(): void
    {
        $this->visitar('caudete-se-mueve', '/')
            ->assertOk()
            ->assertSee('Caudete Se Mueve');
    }

    public function test_the_home_carousel_discovers_all_eight_renamed_images_with_valid_urls(): void
    {
        $expectedNames = [
            'Collage-solidario-carrusel.png',
            'campanya-bicicletas.png',
            'charla-insti.jpg',
            'mercadillo-solidario.jpg',
            'solidaridad-distribucion.png',
            'solifest.png',
            'taller-inf.jpg',
            'voluntariado-logistica.png',
        ];
        sort($expectedNames);

        $carouselDirectory = Site::load('caudete-se-mueve')->assetsPath()
            .DIRECTORY_SEPARATOR.'hero-carousel';
        $actualNames = array_values(array_filter(
            array_map('basename', glob($carouselDirectory.DIRECTORY_SEPARATOR.'*') ?: []),
            fn (string $name): bool => in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true),
        ));
        sort($actualNames);

        $this->assertSame($expectedNames, $actualNames);

        foreach ($expectedNames as $name) {
            $this->assertNotFalse(getimagesize($carouselDirectory.DIRECTORY_SEPARATOR.$name));
        }

        $html = $this->visitar('caudete-se-mueve', '/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/data-slides="([^"]+)"/', $html, $matches));

        $slides = json_decode(
            html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertCount(8, $slides);

        $renderedNames = [];

        foreach ($slides as $slide) {
            $filename = rawurldecode(basename(parse_url($slide['src'], PHP_URL_PATH)));
            $renderedNames[] = $filename;
            $this->assertSame(
                asset('sites/caudete-se-mueve/assets/hero-carousel/'.rawurlencode($filename)),
                $slide['src'],
            );
            $this->assertStringNotContainsString(' ', $slide['src']);
        }

        sort($renderedNames);
        $this->assertSame($expectedNames, $renderedNames);
    }

    public function test_the_work_page_resolves_the_area_two_local_aid_collage(): void
    {
        $site = Site::load('caudete-se-mueve');
        $assetPath = $site->assetsPath().DIRECTORY_SEPARATOR.'que-hacemos'
            .DIRECTORY_SEPARATOR.'ayuda-local.png';

        $this->assertFileExists($assetPath);

        $this->activar('caudete-se-mueve');
        $this->pagina('Qué hacemos', ['slug' => 'que-hacemos']);

        $this->visitar('caudete-se-mueve', '/que-hacemos')
            ->assertOk()
            ->assertSee(asset('sites/caudete-se-mueve/assets/que-hacemos/ayuda-local.png'), false)
            ->assertSee('alt="Vecinas y voluntariado junto a una donación recogida en Caudete."', false)
            ->assertDontSee('Fotografía pendiente');
    }

    public function test_site_asset_urls_encode_each_path_segment_and_use_forward_slashes(): void
    {
        $site = Site::load('caudete-se-mueve');
        $filename = 'Collage de voluntariado Caudete Se Mueve.png';

        $this->assertSame(
            asset('sites/caudete-se-mueve/assets/quienes-somos/Collage%20de%20voluntariado%20Caudete%20Se%20Mueve.png'),
            $site->asset('quienes-somos/'.$filename),
        );
    }

    public function test_each_domain_serves_its_own_site(): void
    {
        $this->visitar('caudete-se-mueve', '/')->assertSee('Caudete Se Mueve');
        $this->visitar('miradas-violetas', '/')->assertSee('Miradas Violetas');
    }

    public function test_footer_uses_site_settings_and_hides_social_networks_without_a_url(): void
    {
        SiteSetting::create([
            'site_id' => 'caudete-se-mueve',
            'footer_title' => 'Estamos en Caudete',
            'address' => 'Calle Mayor, 12',
            'email' => 'contacto@caudete.test',
            'phone' => '+34 600 111 222',
            'facebook_url' => null,
            'instagram_url' => 'https://instagram.com/caudete',
            'x_url' => null,
        ]);
        SiteSetting::create([
            'site_id' => 'miradas-violetas',
            'footer_title' => 'Contacta con Miradas',
            'address' => 'Avenida Violeta, 5',
            'email' => 'hola@miradas.test',
            'phone' => null,
            'facebook_url' => 'https://facebook.com/miradas',
            'instagram_url' => null,
            'x_url' => 'https://x.com/miradas',
        ]);

        $this->visitar('caudete-se-mueve', '/')
            ->assertOk()
            ->assertSee('Calle Mayor, 12')
            ->assertSee('contacto@caudete.test')
            ->assertSee('Instagram')
            ->assertDontSee('Facebook')
            ->assertDontSee('>X<', false);

        $this->visitar('miradas-violetas', '/')
            ->assertOk()
            ->assertSee('Contacta con Miradas')
            ->assertSee('Avenida Violeta, 5')
            ->assertSee('Facebook')
            ->assertSee('X')
            ->assertDontSee('Instagram');
    }

    public function test_the_home_page_shows_the_published_news(): void
    {
        $this->activar('caudete-se-mueve');
        $this->noticia('Noticia visible');

        $this->visitar('caudete-se-mueve', '/')
            ->assertOk()
            ->assertSee('Noticia visible');
    }

    public function test_the_home_page_does_not_list_unpublished_news(): void
    {
        $this->activar('caudete-se-mueve');
        $this->noticia('Borrador', ['is_published' => false]);

        $this->visitar('caudete-se-mueve', '/')
            ->assertOk()
            ->assertDontSee('Borrador');
    }

    public function test_the_news_list_only_shows_published_ones(): void
    {
        $this->activar('caudete-se-mueve');
        $this->noticia('Publicada');
        $this->noticia('Borrador', ['is_published' => false]);
        $this->noticia('Programada', ['published_at' => now()->addWeek()]);

        $this->visitar('caudete-se-mueve', '/noticias')
            ->assertOk()
            ->assertSee('Publicada')
            ->assertDontSee('Borrador')
            ->assertDontSee('Programada');
    }

    public function test_the_news_list_filters_by_partial_title_and_category_and_keeps_filters_in_pagination(): void
    {
        $this->activar('caudete-se-mueve');
        $category = Category::create(['name' => 'Actividades']);
        $otherCategory = Category::create(['name' => 'Comunicados']);

        for ($number = 1; $number <= 10; $number++) {
            $this->noticia(sprintf('Campaña vecinal %02d', $number), [
                'category_id' => $category->id,
            ]);
        }

        $this->noticia('Campaña en otra categoría', ['category_id' => $otherCategory->id]);
        $this->noticia('Otra actividad', ['category_id' => $category->id]);
        $this->noticia('Campaña vecinal borrador', [
            'category_id' => $category->id,
            'is_published' => false,
        ]);

        $this->visitar('caudete-se-mueve', '/noticias?q=Campa%C3%B1a%20vecinal&category='.$category->id)
            ->assertOk()
            ->assertSee('Campaña vecinal 01')
            ->assertDontSee('Campaña en otra categoría')
            ->assertDontSee('Otra actividad')
            ->assertDontSee('Campaña vecinal borrador')
            ->assertDontSee('Campaña vecinal 07')
            ->assertSee('page=2')
            ->assertSee('category='.$category->id)
            ->assertSee('Mostrando')
            ->assertSee('1–6')
            ->assertSee('<strong>10</strong> noticias', false);

        $this->visitar('caudete-se-mueve', '/noticias?q=Campa%C3%B1a%20vecinal&category='.$category->id.'&page=2')
            ->assertOk()
            ->assertSee('Campaña vecinal 10')
            ->assertSee('Campaña vecinal 07')
            ->assertDontSee('Campaña vecinal 06')
            ->assertSee('7–10');

        $this->visitar('caudete-se-mueve', '/noticias?q=vecinal')
            ->assertOk()
            ->assertSee('Campaña vecinal 01')
            ->assertDontSee('Otra actividad');

        $this->visitar('caudete-se-mueve', '/noticias?category='.$category->id)
            ->assertOk()
            ->assertSee('Campaña vecinal 01')
            ->assertDontSee('Campaña en otra categoría');

        $this->visitar('caudete-se-mueve', '/noticias')
            ->assertOk()
            ->assertSee('Limpiar filtros')
            ->assertSee('name="q" value=""', false)
            ->assertSee('<option value="" selected>Todas las categorías</option>', false)
            ->assertDontSee('Campaña vecinal borrador');

        $this->visitar('caudete-se-mueve', '/noticias?q=sin-resultados')
            ->assertOk()
            ->assertSee('No se han encontrado noticias con esos filtros.')
            ->assertSee('Limpiar filtros y ver todas las noticias');
    }

    public function test_a_news_detail_renders(): void
    {
        $this->activar('caudete-se-mueve');
        $post = $this->noticia('Detalle de prueba');

        $this->visitar('caudete-se-mueve', '/noticias/'.$post->slug)
            ->assertOk()
            ->assertSee('Detalle de prueba')
            ->assertSee('Cuerpo de la noticia.');
    }

    public function test_a_news_detail_renders_rich_editor_html_and_sanitizes_unsafe_tags(): void
    {
        $this->activar('caudete-se-mueve');
        $post = $this->noticia('Mercadillo solidario', [
            'body' => '<p>Ven y colaborá comprando en nuestro mercadillo.<br></p><script>alert(1)</script>',
        ]);

        $this->visitar('caudete-se-mueve', '/noticias/'.$post->slug)
            ->assertOk()
            ->assertSee('<p>Ven y colaborá comprando en nuestro mercadillo.', false)
            ->assertDontSee('&lt;p&gt;Ven y colaborá', false)
            ->assertDontSee('<script', false)
            ->assertDontSee('alert(1)');
    }

    public function test_an_unpublished_news_is_not_reachable(): void
    {
        $this->activar('caudete-se-mueve');
        $post = $this->noticia('Secreto', ['is_published' => false]);

        // 404 y no un 200 con la noticia escondida: la URL no debe revelar
        // siquiera que el contenido existe.
        $this->visitar('caudete-se-mueve', '/noticias/'.$post->slug)->assertNotFound();
    }

    public function test_a_page_renders(): void
    {
        $this->activar('caudete-se-mueve');
        $page = $this->pagina('Quiénes somos');

        $this->visitar('caudete-se-mueve', '/'.$page->slug)
            ->assertOk()
            ->assertSee('Quiénes somos')
            ->assertSee('Cuerpo de la página.');
    }

    public function test_the_work_page_renders_a_safe_placeholder_when_an_asset_is_missing(): void
    {
        $site = new class('caudete-se-mueve', 'Caudete Se Mueve') extends Site
        {
            public function asset(?string $path): ?string
            {
                return null;
            }
        };

        $html = view('public.pages.show', [
            'site' => $site,
            'page' => new Page([
                'title' => 'Qué hacemos',
                'slug' => 'que-hacemos',
                'body' => '',
            ]),
            'pageLinks' => collect(),
            'navPages' => collect(),
            'footerContact' => ['title' => 'Contacto'],
            'socialLinks' => [],
            'legalLinks' => [],
        ])->render();

        $this->assertStringContainsString('work-placeholder--default', $html);
        $this->assertStringContainsString('aria-label="Ayuda Humanitaria y Cooperación Internacional"', $html);
        $this->assertStringContainsString('Fotografía pendiente', $html);
        $this->assertStringNotContainsString('work-placeholder-caption', $html);
    }

    public function test_an_unpublished_page_is_not_reachable(): void
    {
        $this->activar('caudete-se-mueve');
        $page = $this->pagina('Página oculta', ['is_published' => false]);

        $this->visitar('caudete-se-mueve', '/'.$page->slug)->assertNotFound();
    }

    public function test_unpublished_pages_are_missing_from_navigation_footer_and_sitemap(): void
    {
        $this->activar('caudete-se-mueve');
        $menuPage = $this->pagina('Quiénes somos', [
            'slug' => 'quienes-somos',
            'is_published' => false,
        ]);
        $legalPage = $this->pagina('Aviso legal', [
            'slug' => 'aviso-legal',
            'is_published' => false,
        ]);
        $privacyPage = $this->pagina('Política de privacidad', [
            'slug' => 'privacidad',
            'is_published' => false,
        ]);
        $otherPage = $this->pagina('Página temporal oculta', [
            'slug' => 'pagina-temporal-oculta',
            'is_published' => false,
        ]);
        $this->pagina('Junta directiva', ['slug' => 'junta-directiva']);
        $baseUrl = 'http://caudete-se-mueve.test';

        $this->visitar('caudete-se-mueve', '/junta-directiva')
            ->assertOk()
            ->assertDontSee($baseUrl.'/'.$menuPage->slug)
            ->assertDontSee($baseUrl.'/'.$legalPage->slug)
            ->assertDontSee($baseUrl.'/'.$privacyPage->slug);

        $this->visitar('caudete-se-mueve', '/sitemap.xml')
            ->assertOk()
            ->assertDontSee($baseUrl.'/'.$menuPage->slug)
            ->assertDontSee($baseUrl.'/'.$legalPage->slug)
            ->assertDontSee($baseUrl.'/'.$privacyPage->slug)
            ->assertDontSee($baseUrl.'/'.$otherPage->slug);
    }

    public function test_internal_page_links_follow_publication_state_and_return_when_republished(): void
    {
        $this->activar('caudete-se-mueve');
        $pages = collect([
            'quienes-somos' => $this->pagina('Quiénes somos', ['slug' => 'quienes-somos']),
            'que-hacemos' => $this->pagina('Qué hacemos', ['slug' => 'que-hacemos']),
            'colabora' => $this->pagina('Colabora', ['slug' => 'colabora']),
            'donaciones' => $this->pagina('Donaciones', ['slug' => 'donaciones']),
            'junta-directiva' => $this->pagina('Junta directiva', ['slug' => 'junta-directiva']),
            'aviso-legal' => $this->pagina('Aviso legal', ['slug' => 'aviso-legal']),
            'privacidad' => $this->pagina('Privacidad', ['slug' => 'privacidad']),
            'contacto' => $this->pagina('Contacto', ['slug' => 'contacto']),
        ]);
        $this->activar('miradas-violetas');
        $this->pagina('Quiénes somos de Miradas', [
            'slug' => 'quienes-somos',
            'is_published' => false,
        ]);
        $this->activar('caudete-se-mueve');
        $baseUrl = 'http://caudete-se-mueve.test';

        $this->visitar('caudete-se-mueve', '/')
            ->assertSee($baseUrl.'/quienes-somos')
            ->assertSee($baseUrl.'/que-hacemos')
            ->assertSee($baseUrl.'/colabora')
            ->assertSee($baseUrl.'/junta-directiva')
            ->assertSee($baseUrl.'/aviso-legal')
            ->assertSee($baseUrl.'/privacidad');
        $this->visitar('caudete-se-mueve', '/que-hacemos')
            ->assertSee($baseUrl.'/donaciones');

        foreach ($pages as $slug => $page) {
            if ($slug !== 'contacto') {
                $page->is_published = false;
                $page->save();
            }
        }

        $home = $this->visitar('caudete-se-mueve', '/')->assertOk();
        $shell = $this->visitar('caudete-se-mueve', '/contacto')->assertOk();
        $sitemap = $this->visitar('caudete-se-mueve', '/sitemap.xml')->assertOk();

        foreach ($pages as $slug => $page) {
            if ($slug === 'contacto') {
                continue;
            }

            $url = $baseUrl.'/'.$slug;
            $home->assertDontSee($url);
            $shell->assertDontSee($url);
            $sitemap->assertDontSee($url);
            $this->visitar('caudete-se-mueve', '/'.$slug)->assertNotFound();
        }

        foreach ($pages as $slug => $page) {
            if ($slug !== 'contacto') {
                $page->is_published = true;
                $page->save();
            }
        }

        $home = $this->visitar('caudete-se-mueve', '/')->assertOk();
        foreach (['quienes-somos', 'que-hacemos', 'colabora', 'junta-directiva', 'aviso-legal', 'privacidad'] as $slug) {
            $home->assertSee($baseUrl.'/'.$slug);
        }
        $this->visitar('caudete-se-mueve', '/que-hacemos')
            ->assertOk()
            ->assertSee($baseUrl.'/donaciones');
    }

    public function test_a_category_lists_only_its_own_news(): void
    {
        $this->activar('caudete-se-mueve');
        $category = Category::create(['name' => 'Actividades']);
        $this->noticia('De actividades', ['category_id' => $category->id]);
        $this->noticia('De otra cosa');

        $this->visitar('caudete-se-mueve', '/categorias/'.$category->slug)
            ->assertOk()
            ->assertSee('De actividades')
            ->assertDontSee('De otra cosa');
    }

    public function test_a_site_never_shows_the_news_of_another_site(): void
    {
        $this->activar('caudete-se-mueve');
        $this->noticia('Noticia de Caudete');

        $this->activar('miradas-violetas');
        $this->noticia('Noticia de Miradas');

        $this->visitar('miradas-violetas', '/')
            ->assertOk()
            ->assertSee('Noticia de Miradas')
            ->assertDontSee('Noticia de Caudete');

        $this->visitar('caudete-se-mueve', '/')
            ->assertOk()
            ->assertSee('Noticia de Caudete')
            ->assertDontSee('Noticia de Miradas');
    }

    public function test_a_site_cannot_reach_the_news_of_another_site_by_url(): void
    {
        // La noticia se crea en Caudete y se pide su slug desde el dominio de
        // Miradas. Aunque la URL sea correcta, SiteScope debe impedir el acceso.
        $this->activar('caudete-se-mueve');
        $post = $this->noticia('Noticia de Caudete');

        $this->visitar('miradas-violetas', '/noticias/'.$post->slug)->assertNotFound();
        $this->visitar('miradas-violetas', '/noticias')->assertOk()->assertDontSee('Noticia de Caudete');
    }

    public function test_two_sites_can_have_a_page_with_the_same_slug(): void
    {
        $this->activar('caudete-se-mueve');
        $this->pagina('Quiénes somos', ['body' => 'Somos de Caudete.']);

        $this->activar('miradas-violetas');
        $this->pagina('Quiénes somos', ['body' => 'Somos de Miradas.']);

        $this->visitar('miradas-violetas', '/quienes-somos')
            ->assertOk()
            ->assertSee('Somos de Miradas.')
            ->assertDontSee('Somos de Caudete.');

        $this->visitar('caudete-se-mueve', '/quienes-somos')
            ->assertOk()
            ->assertSee('Somos de Caudete.')
            ->assertDontSee('Somos de Miradas.');
    }

    public function test_a_site_cannot_reach_the_category_of_another_site(): void
    {
        $this->activar('caudete-se-mueve');
        $category = Category::create(['name' => 'Actividades de Caudete']);

        $this->visitar('miradas-violetas', '/categorias/'.$category->slug)->assertNotFound();
    }

    public function test_the_page_uses_the_colors_of_the_site_being_served(): void
    {
        // Los colores viajan como variables CSS, así que las dos webs
        // comparten una sola hoja de estilos compilada.
        $this->visitar('caudete-se-mueve', '/')
            ->assertSee('--site-primary: #1d4ed8', false);

        $this->visitar('miradas-violetas', '/')
            ->assertSee('--site-primary: #7e22ce', false);
    }

    public function test_the_reserved_paths_are_not_mistaken_for_pages(): void
    {
        // El slug de página ocupa un solo segmento, así que sin excluir estos
        // nombres /admin se interpretaría como una página llamada "admin".
        $this->visitar('caudete-se-mueve', '/admin')->assertNotFound();
        $this->visitar('caudete-se-mueve', '/api')->assertNotFound();
    }

    public function test_the_sitemap_lists_only_the_content_of_the_site_being_served(): void
    {
        $this->activar('caudete-se-mueve');
        $this->noticia('Noticia de Caudete');
        $categoria = Category::create(['name' => 'Actividades de Caudete']);
        $this->pagina('Pagina de Caudete');

        $this->activar('miradas-violetas');
        $this->noticia('Noticia de Miradas');
        $this->pagina('Pagina de Miradas');

        $sitemap = $this->visitar('miradas-violetas', '/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = $sitemap->getContent();

        $this->assertStringContainsString('<loc>http://miradas-violetas.test</loc>', $xml);
        $this->assertStringContainsString('<loc>http://miradas-violetas.test/noticias/noticia-de-miradas</loc>', $xml);
        $this->assertStringContainsString('<loc>http://miradas-violetas.test/pagina-de-miradas</loc>', $xml);

        $this->assertStringNotContainsString('caudete', $xml);
        $this->assertStringNotContainsString('Noticia de Caudete', $xml);
    }

    public function test_the_sitemap_skips_empty_categories_and_drafts(): void
    {
        $this->activar('caudete-se-mueve');
        $vacia = Category::create(['name' => 'Categoria vacia']);
        $conNoticias = Category::create(['name' => 'Actividades']);
        $this->noticia('Visible', ['category_id' => $conNoticias->id]);
        $this->noticia('Borrador', ['is_published' => false]);
        $this->pagina('Borrador', ['is_published' => false]);

        $xml = $this->visitar('caudete-se-mueve', '/sitemap.xml')->getContent();

        // Una categoría sin noticias publicadas sería una página vacía.
        $this->assertStringNotContainsString($vacia->slug, $xml);
        $this->assertStringContainsString('/categorias/'.$conNoticias->slug, $xml);
        $this->assertStringNotContainsString('/noticias/borrador', $xml);
        $this->assertStringNotContainsString('/borrador<', $xml);
    }

    public function test_each_site_serves_its_own_sitemap(): void
    {
        $this->visitar('caudete-se-mueve', '/sitemap.xml')
            ->assertOk()
            ->assertSee('http://caudete-se-mueve.test', false);

        $this->visitar('miradas-violetas', '/sitemap.xml')
            ->assertOk()
            ->assertSee('http://miradas-violetas.test', false);
    }

    public function test_robots_points_to_the_sitemap_and_hides_the_panel(): void
    {
        $robots = $this->visitar('caudete-se-mueve', '/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->getContent();

        $this->assertStringContainsString('Sitemap: http://caudete-se-mueve.test/sitemap.xml', $robots);
        $this->assertStringContainsString('Disallow: /caudete-se-mueve/admin/', $robots);
        $this->assertStringNotContainsString('miradas', $robots);
    }

    public function test_a_news_describes_itself_to_the_networks(): void
    {
        // Open Graph y Twitter Cards: lo que se comparte en redes.
        $this->activar('caudete-se-mueve');
        $post = $this->noticia('Noticia para redes', [
            'excerpt' => 'La entradilla que vera el navegador al compartir.',
            'cover_image' => 'portadas/noticia.jpg',
        ]);

        $html = $this->visitar('caudete-se-mueve', '/noticias/'.$post->slug)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Noticia para redes · Caudete Se Mueve">', $html);
        $this->assertStringContainsString('og:description" content="La entradilla que vera el navegador al compartir."', $html);
        $this->assertStringContainsString('og:image" content="http://caudete-se-mueve.test/storage/portadas/noticia.jpg"', $html);
        $this->assertStringContainsString('og:url" content="http://caudete-se-mueve.test/noticias/'.$post->slug.'"', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('article:published_time', $html);
    }

    public function test_a_news_without_a_cover_image_falls_back_to_the_social_card_of_the_site(): void
    {
        $this->activar('caudete-se-mueve');
        $post = $this->noticia('Noticia sin portada');

        $html = $this->visitar('caudete-se-mueve', '/noticias/'.$post->slug)
            ->assertOk()
            ->getContent();

        // La tarjeta del sitio, y no el logo: un SVG no se dibuja en redes.
        $this->assertStringContainsString('<meta property="og:image" content="http://caudete-se-mueve.test/sites/caudete-se-mueve/assets/social.png">', $html);
    }

    public function test_the_home_page_describes_itself_with_the_data_of_the_site(): void
    {
        // Sin secciones propias, los metadatos salen del site.php de cada sitio.
        $this->visitar('caudete-se-mueve', '/')
            ->assertOk()
            ->assertSee('<meta property="og:site_name" content="Caudete Se Mueve">', false)
            ->assertSee('<meta property="og:type" content="website">', false);

        $this->visitar('miradas-violetas', '/')
            ->assertOk()
            ->assertSee('<meta property="og:site_name" content="Miradas Violetas">', false);
    }
}

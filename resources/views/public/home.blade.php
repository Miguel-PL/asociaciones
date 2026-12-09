@extends('layouts.site')

@section('title', $site->name)
@section('meta_description', $site->description)

@section('content')
    <section class="home-hero" aria-labelledby="home-title">
        <div class="home-hero-copy">
            <p class="eyebrow"><span></span> Plataforma ciudadana · Caudete</p>
            <h1 id="home-title">Una comunidad<br>que <em>se mueve</em>.</h1>
            <p class="home-hero-description">Caudete Se Mueve es un colectivo vecinal que transforma la solidaridad de nuestro municipio en acción. Trabajamos por los Derechos Humanos, la justicia social y el apoyo a las personas en situación de vulnerabilidad, aquí y más allá de nuestras fronteras.</p>
            <div class="home-hero-actions">
                @if ($page = $pageLinks->get('que-hacemos'))
                    <a class="button button-dark" href="{{ route('pages.show', $page) }}">Qué hacemos</a>
                @endif
                @if ($page = $pageLinks->get('quienes-somos'))
                    <a class="button home-button-secondary" href="{{ route('pages.show', $page) }}">Quiénes somos</a>
                @endif
            </div>
        </div>
        <figure class="home-hero-art">
            @if ($site->slug === 'caudete-se-mueve')
                @if (count($heroCarouselImages) > 0)
                    <div class="home-hero-carousel" role="group" data-hero-carousel data-slides="{{ json_encode($heroCarouselImages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" aria-label="Fotografías de Caudete Se Mueve" aria-roledescription="carrusel">
                        <div class="home-carousel-stage">
                            <img class="home-carousel-image is-active" src="{{ $heroCarouselImages[0]['src'] }}" alt="{{ $heroCarouselImages[0]['alt'] }}" fetchpriority="high" decoding="async">
                            <img class="home-carousel-image" alt="" aria-hidden="true" decoding="async">
                        </div>
                        @if (count($heroCarouselImages) > 1)
                            <button class="home-carousel-arrow home-carousel-previous" type="button" aria-label="Fotografía anterior"><span aria-hidden="true">‹</span></button>
                            <button class="home-carousel-arrow home-carousel-next" type="button" aria-label="Fotografía siguiente"><span aria-hidden="true">›</span></button>
                            <div class="home-carousel-indicators" aria-label="Seleccionar fotografía">
                                @foreach ($heroCarouselImages as $index => $image)
                                    <button class="home-carousel-indicator{{ $index === 0 ? ' is-active' : '' }}" type="button" aria-label="Mostrar fotografía {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}"></button>
                                @endforeach
                            </div>
                            <span class="visually-hidden" data-carousel-status aria-live="polite"></span>
                        @endif
                    </div>
                @else
                    <div class="home-carousel-fallback" role="img" aria-label="Caudete Se Mueve, comunidad y solidaridad">
                        <span class="home-carousel-fallback-mark" aria-hidden="true">✳</span>
                        <span>Una comunidad<br>que se mueve</span>
                    </div>
                @endif
            @else
                <div class="home-art-orbit">
                    <div class="home-art-image-frame">
                        <img src="{{ $site->asset($site->logo) }}" alt="Logotipo de {{ $site->name }}" fetchpriority="high">
                    </div>
                </div>
            @endif
        </figure>
        <a class="hero-scroll" href="#actualidad"><span></span> Sigue explorando</a>
    </section>

    <section class="news-section home-news-section" id="actualidad" aria-labelledby="news-title">
        <div class="section-heading">
            <div><p class="eyebrow">Lo que pasa, lo que nos mueve</p><h2 id="news-title">Actualidad <span>de la asociación.</span></h2></div>
            <a class="text-link" href="{{ route('posts.index') }}">Todas las noticias</a>
        </div>

        @if ($posts->isEmpty())
            <div class="empty-state"><p class="eyebrow">Pronto, más noticias</p><p>Todavía no hay noticias publicadas. Vuelve pronto para conocer la actualidad de Caudete Se Mueve.</p></div>
        @else
            <div class="news-grid home-news-grid">
                @foreach ($posts as $post)
                    @include('public.partials.post-card', ['post' => $post])
                @endforeach
            </div>
        @endif
    </section>

    <section class="participation-band home-participation" aria-labelledby="home-participation-title">
        <div class="participation-symbol" aria-hidden="true">✳</div>
        <div><p class="eyebrow">Las cosas cambian cuando nos implicamos</p><h2 id="home-participation-title">La solidaridad se construye entre todos.</h2></div>
        <div class="participation-action"><p>Cada gesto cuenta. Súmate a nuestra comunidad y ayúdanos a transformar la solidaridad en acción.</p>
            @if ($page = $pageLinks->get('colabora'))
                <a class="button button-light" href="{{ route('pages.show', $page) }}">Quiero colaborar</a>
            @endif
        </div>
    </section>
@endsection

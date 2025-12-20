@if ($config->website_maintenance_enabled ?? null)
    <div class="text-white bg-danger p-2 text-center">
        <i class="bi bi-info-circle"></i> {{ __('Website is in maintenance mode. Regular users and visitors can not see this page.') }}
    </div>
@endif


<nav class="navbar navbar-expand-lg @if ($config->tpl_navbar_sticky ?? null) sticky-top @endif style_navbar">
    <div class="@if ($templateConfig->website_container_fluid ?? null) container-fluid @else container-xxl @endif">

        @if (!($config->tpl_navbar_hide_logo ?? null))
            <a class="navbar-brand" href="{{ route('home') }}">
                @if ($config->logo ?? null)
                    <img src="{{ asset('uploads/' . $config->logo) }}" alt="{{ $config->site_label ?? 'Nura' }}">
                @endif
            </a>
        @endif

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar1" aria-controls="navbar1" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"><i class="bi bi-list" style="font-size: 2rem;"></i></span>
        </button>

        <div class="collapse navbar-collapse" id="navbar1">
            <ul class="navbar-nav ms-auto">

                @foreach (menu_links() as $navbar_link)
                    @if (!empty($navbar_link->dropdown))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ $navbar_link->css_class ?? null }}" href="#" id="navbarDropdown_{{ $navbar_link->label }}" role="button" data-bs-toggle="dropdown"
                                aria-expanded="false">
                                {{ $navbar_link->label }} <i class="bi bi-chevron-down"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-lg-end style_navbar_dropdown" aria-labelledby="navbarDropdown_{{ $navbar_link->label }}">
                                @foreach ($navbar_link->dropdown as $navbar_dropdown_link)
                                    <li>
                                        <a @if ($navbar_dropdown_link->new_tab == 1) target="_blank" @endif class="dropdown-item" href="{{ $navbar_dropdown_link->url }}">
                                            @if ($navbar_dropdown_link->icon)
                                                <span class="me-2">{!! $navbar_dropdown_link->icon !!}</span>
                                            @endif
                                            {{ $navbar_dropdown_link->label }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li class="nav-item {{ $config->tpl_navbar_links_margin ?? null }}">
                            <a @if ($navbar_link->new_tab == 1) target="_blank" @endif class="nav-link {{ $navbar_link->css_class ?? null }}" href="{{ $navbar_link->url ?? null }}"
                                title="{{ get_site_label() }}">
                                @if ($navbar_link->icon)
                                    {!! $navbar_link->icon !!}
                                @endif {{ $navbar_link->label }}
                            </a>
                        </li>
                    @endif
                @endforeach


                @if (!($config->tpl_navbar_hide_auth ?? null))
                    @if (Auth::user() ?? null)
                        <li class="nav-item">
                            <a href="{{ route('account') }}" class="nav-link"><img class="avatar rounded-circle me-1" style="max-height: 24px;" alt="{{ Auth::user()->name }}" src="{{ avatar_icon(Auth::user()->id) }}">
                                {{ strtok(Auth::user()->name, ' ') }}</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a href="{{ route('account') }}" class="nav-link"><i class="bi bi-person me-2"></i> <span class="d-none d-md-inline-block"> {{ __('My account') }}</span></a>
                        </li>
                    @endif                        
                @endif
            </ul>

            @if ($templateConfig->navbar_show_search_form ?? null)
                <form class="d-flex ms-3" role="search" methpd="get" action="{{ route('posts.search') }}">
                    <input class="form-control me-2" type="search" name="s" placeholder="{{ __('Search') }}" aria-label="{{ __('Search') }}">
                </form>
            @endif
        </div>
    </div>
</nav>

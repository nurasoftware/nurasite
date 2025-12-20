<li class="sidebar-item @if (($active_menu ?? null) == 'tickets') active @endif">
    <a href="{{ route('admin.tickets') }}" class='sidebar-link'>
        <i class="bi bi-ticket"></i>
        <span>{{ __('Tickets') }}</span>
    </a>
</li>

<li class="sidebar-item @if (($active_menu ?? null) == 'feedbacks') active @endif">
    <a href="{{ route('admin.tickets') }}" class='sidebar-link'>
        <i class="bi bi-star"></i>
        <span>{{ __('Feedbacks') }}</span>
    </a>
</li>

<li class="sidebar-item has-sub @if (($active_menu ?? null) == 'config') active @endif">
    <a href="#" class='sidebar-link'>
        <i class="bi bi-gear"></i>
        <span>{{ __('Configuration') }}</span>
    </a>
    <ul class="submenu @if (($active_menu ?? null) == 'config') active @endif">
        @if (Auth::user()->hasRole('admin'))
            <li class="submenu-item @if (($active_submenu ?? null) == 'departments') active @endif">
                <a href="{{ route('admin.tickets-departments.index') }}">{{ __('Departments') }}</a>
            </li>

            <li class="submenu-item @if (($active_submenu ?? null) == 'cf') active @endif">
                <a href="{{ route('admin.tickets.cf.all') }}">{{ __('Custom fields') }}</a>
            </li>

            <li class="submenu-item @if (($active_submenu ?? null) == 'config') active @endif">
                <a href="{{ route('admin.tickets.config') }}">{{ __('Settings') }}</a>
            </li>
        @endif
    </ul>
</li>

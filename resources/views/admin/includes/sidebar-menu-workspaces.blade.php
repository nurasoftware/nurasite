<li class="sidebar-item @if (($active_menu ?? null) == 'public') active @endif">
    <a href="{{ route('admin.workspaces.show', ['code' => $publicSpace->code]) }}" class='sidebar-link'>
        <i class="bi bi-eye me-1"></i>
        <span>{{ __('Public workspace') }}</span>
    </a>
</li>

@if ($personalSpace ?? null)
    <li class="sidebar-item @if (($active_menu ?? null) == 'personal') active @endif">
        <a href="{{ route('admin.workspaces.show', ['code' => $personalSpace->code]) }}" class='sidebar-link'>
            <i class="bi bi-lock me-1"></i>
            <span>{{ __('My personal space') }}</span>
        </a>
    </li>
@endif

@foreach ($sidebarPrivateSpaces as $sidebar_space)
    <li class="sidebar-item @if (($active_submenu ?? null) == "space_$sidebar_space->code") active @endif">
        <a href="{{ route('admin.workspaces.show', ['code' => $sidebar_space->code]) }}" class='sidebar-link'>

            @if ($sidebar_space->type == 'public')
                <i class="bi bi-eye"></i>
                <span>{{ __('Public workspace') }}</span>
            @elseif ($sidebar_space->type == 'private')
                <i class="bi bi-lock"></i>
                <span>{{ __('Private workspace') }}</span>
            @else
                <i class="bi bi-square-fill me-1" style="color: {{ $sidebar_space->color ?? '#ffe599' }}"></i>
                <span>{{ $sidebar_space->title }}</span>
            @endif
        </a>
    </li>
@endforeach

<li class="sidebar-item @if (($active_menu ?? null) == 'workspaces') active @endif">
    <a href="{{ route('admin.workspaces.index') }}" class='sidebar-link'>
        <i class="bi bi-person-workspace"></i>
        <span>{{ __('Manage workspaces') }}</span>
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
                <a href="{{ route('admin.tickets-departments.index') }}">{{ __('Manage workflows') }}</a>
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

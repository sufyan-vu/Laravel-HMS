
@php
    $hasChildren = $location->children->isNotEmpty();
    $type = strtolower($location->type ?? 'section');

    $iconPaths = [
        'building' => '<path d="M4 21V4h16v17M8 21v-4h3v4M14 8h2M8 8h2M14 12h2M8 12h2M3 21h18"/>',
        'floor' => '<path d="M3 8h18M3 16h18M5 4h14v16H5zM8 12h2m4 0h2"/>',
        'ward' => '<path d="M3 20V8h18v12M3 13h18M7 8V5h10v3M7 16h3m4 0h3"/>',
        'room' => '<path d="M4 21V3h16v18M4 10h16M10 10v11M14 15h2"/>',
        'hall' => '<path d="M3 21V5h18v16M3 10h18M8 5v5m8-5v5M8 15h8"/>',
        'section' => '<path d="M4 4h16v16H4zM4 10h16M10 10v10"/>',
    ];

    $iconPath = $iconPaths[$type] ?? $iconPaths['section'];
@endphp

<div
    class="location-node"
    data-name="{{ strtolower($location->name) }}"
    data-code="{{ strtolower($location->code ?? '') }}"
    data-type="{{ $type }}"
    data-status="{{ $location->is_active ? 'active' : 'inactive' }}"
>
    @if($hasChildren)
        <details class="location-details" open>
            <summary class="location-summary">

                <span class="location-node-info">
                    <svg class="location-type-icon"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.9"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        {!! $iconPath !!}
                    </svg>

                    <strong class="location-name">
                        {{ $location->name }}
                    </strong>

                    @if($location->code)
                        <span class="location-code">
                            [{{ $location->code }}]
                        </span>
                    @endif
                </span>

                <span class="location-actions">
                    @if(auth()->user()->hasPermission('locations.create'))
                        <a
                            href="{{ route('locations.create', ['parent_id' => $location->id]) }}"
                            class="location-action"
                            title="Add Child Location"
                            aria-label="Add child location"
                            onclick="event.stopPropagation()"
                        >+</a>
                    @endif

                    @if(auth()->user()->hasPermission('locations.update'))
                        <a
                            href="{{ route('locations.edit', $location) }}"
                            class="location-action"
                            title="Edit Location"
                            aria-label="Edit location"
                            onclick="event.stopPropagation()"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 16.5V20h3.5L19 8.5 15.5 5 4 16.5zM13.5 7l3.5 3.5"/>
                            </svg>
                        </a>

                        <form
                            action="{{ route('locations.toggle-status', $location) }}"
                            method="POST"
                            class="location-action-form"
                            onsubmit="return confirm('Are you sure you want to {{ $location->is_active ? 'deactivate' : 'activate' }} this location?')"
                            onclick="event.stopPropagation()"
                        >
                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                class="location-action {{ $location->is_active ? 'action-deactivate' : 'action-activate' }}"
                                title="{{ $location->is_active ? 'Deactivate Location' : 'Activate Location' }}"
                                aria-label="{{ $location->is_active ? 'Deactivate location' : 'Activate location' }}"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    @if($location->is_active)
                                        <path d="M5 5l14 14M19 5L5 19"/>
                                    @else
                                        <path d="M5 12l5 5L19 7"/>
                                    @endif
                                </svg>
                            </button>
                        </form>
                    @endif
                </span>

            </summary>

            <div class="location-children">
                @foreach($location->children as $child)
                    @include('locations._tree-node', ['location' => $child])
                @endforeach
            </div>
        </details>
    @else
        <div class="location-leaf-row">

            <span class="location-node-info">
                <svg class="location-type-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.9"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    {!! $iconPath !!}
                </svg>

                <strong class="location-name">
                    {{ $location->name }}
                </strong>

                @if($location->code)
                    <span class="location-code">
                        [{{ $location->code }}]
                    </span>
                @endif
            </span>

            <span class="location-actions">
                @if(auth()->user()->hasPermission('locations.create'))
                    <a
                        href="{{ route('locations.create', ['parent_id' => $location->id]) }}"
                        class="location-action"
                        title="Add Child Location"
                        aria-label="Add child location"
                    >+</a>
                @endif

                @if(auth()->user()->hasPermission('locations.update'))
                    <a
                        href="{{ route('locations.edit', $location) }}"
                        class="location-action"
                        title="Edit Location"
                        aria-label="Edit location"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 16.5V20h3.5L19 8.5 15.5 5 4 16.5zM13.5 7l3.5 3.5"/>
                        </svg>
                    </a>

                    <form
                        action="{{ route('locations.toggle-status', $location) }}"
                        method="POST"
                        class="location-action-form"
                        onsubmit="return confirm('Are you sure you want to {{ $location->is_active ? 'deactivate' : 'activate' }} this location?')"
                    >
                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="location-action {{ $location->is_active ? 'action-deactivate' : 'action-activate' }}"
                            title="{{ $location->is_active ? 'Deactivate Location' : 'Activate Location' }}"
                            aria-label="{{ $location->is_active ? 'Deactivate location' : 'Activate location' }}"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                @if($location->is_active)
                                    <path d="M5 5l14 14M19 5L5 19"/>
                                @else
                                    <path d="M5 12l5 5L19 7"/>
                                @endif
                            </svg>
                        </button>
                    </form>
                @endif
            </span>

        </div>
    @endif
</div>

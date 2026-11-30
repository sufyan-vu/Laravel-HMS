
<div class="location-checkbox-node">

    <label class="location-checkbox-label">
        <input
            type="checkbox"
            class="location-checkbox"
            name="locations[]"
            value="{{ $location->id }}"
            @checked(in_array($location->id, $selectedLocationIds))
        >

        <span class="location-checkbox-name">
            <strong>{{ $location->name }}</strong>

            <span class="location-checkbox-meta">
                {{ ucfirst($location->type) }} — {{ $location->code }}
            </span>
        </span>
    </label>

    @if($location->activeChildren->isNotEmpty())
        <div class="location-checkbox-children">
            @foreach($location->activeChildren as $child)
                @include('departments._location-checkbox', [
                    'location' => $child,
                    'selectedLocationIds' => $selectedLocationIds
                ])
            @endforeach
        </div>
    @endif

</div>

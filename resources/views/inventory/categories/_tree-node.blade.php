
<div class="category-node" style="border-bottom:1px solid #dfe3e7;"
     data-category-name="{{ strtolower($category->name . ' ' . $category->code) }}">

    @if($category->children->isNotEmpty())
        <details>
            <summary style="padding:10px 8px; cursor:pointer; background:#f3f5f7;">
                <span style="display:inline-flex; align-items:center; gap:10px;">

                    <span>
                        <strong>{{ $category->name }}</strong>
                        <span style="color:#6c757d; font-size:12px;">
                            [{{ $category->code }}] — {{ $category->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </span>

                    <span style="display:inline-flex; gap:5px; margin-left:8px;"
                          onclick="event.stopPropagation();">

                        @if(auth()->user()->hasPermission('inventory.categories.create'))
                            <a href="{{ route('inventory.categories.create', ['parent_id' => $category->id]) }}"
                               class="btn btn-secondary"
                               title="Add Subcategory"
                               aria-label="Add Subcategory"
                               style="padding:3px 9px; min-width:30px; text-align:center;">+</a>
                        @endif

                        @if(auth()->user()->hasPermission('inventory.categories.update'))
                            <a href="{{ route('inventory.categories.edit', $category) }}"
                               class="btn btn-secondary"
                               title="Edit Category"
                               aria-label="Edit Category"
                               style="padding:3px 9px;">&#9998;</a>

                            <form method="POST"
                                  action="{{ route('inventory.categories.toggle-status', $category) }}"
                                  style="display:inline; margin:0;"
                                  onsubmit="return confirm('Are you sure you want to {{ $category->is_active ? 'deactivate' : 'activate' }} this category?');">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                        class="btn btn-secondary"
                                        title="{{ $category->is_active ? 'Deactivate' : 'Activate' }}"
                                        aria-label="{{ $category->is_active ? 'Deactivate' : 'Activate' }}"
                                        style="padding:3px 9px;">
                                    {{ $category->is_active ? '−' : '+' }}
                                </button>
                            </form>
                        @endif

                    </span>
                </span>
            </summary>

            <div style="margin-left:20px; padding-left:12px; border-left:2px solid #d5dce3;">
                @foreach($category->children as $child)
                    @include('inventory.categories._tree-node', [
                        'category' => $child,
                        'level' => $level + 1
                    ])
                @endforeach
            </div>
        </details>

    @else
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 8px;">

            <div style="padding-left:20px;">
                <strong>{{ $category->name }}</strong>
                <span style="color:#6c757d; font-size:12px;">
                    [{{ $category->code }}] — {{ $category->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>

            <div style="display:flex; align-items:center; gap:5px; flex-shrink:0;">

                @if(auth()->user()->hasPermission('inventory.categories.create'))
                    <a href="{{ route('inventory.categories.create', ['parent_id' => $category->id]) }}"
                       class="btn btn-secondary"
                       title="Add Subcategory"
                       aria-label="Add Subcategory"
                       style="padding:3px 9px;">+</a>
                @endif

                @if(auth()->user()->hasPermission('inventory.categories.update'))
                    <a href="{{ route('inventory.categories.edit', $category) }}"
                       class="btn btn-secondary"
                       title="Edit Category"
                       aria-label="Edit Category"
                       style="padding:3px 9px;">&#9998;</a>

                    <form method="POST"
                          action="{{ route('inventory.categories.toggle-status', $category) }}"
                          style="margin:0;"
                          onsubmit="return confirm('Are you sure you want to {{ $category->is_active ? 'deactivate' : 'activate' }} this category?');">
                        @csrf
                        @method('PATCH')

                        <button type="submit"
                                class="btn btn-secondary"
                                title="{{ $category->is_active ? 'Deactivate' : 'Activate' }}"
                                aria-label="{{ $category->is_active ? 'Deactivate' : 'Activate' }}"
                                style="padding:3px 9px;">
                            {{ $category->is_active ? '−' : '+' }}
                        </button>
                    </form>
                @endif

            </div>
        </div>
    @endif

</div>

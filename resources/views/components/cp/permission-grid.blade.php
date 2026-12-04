<div class="table-container card" tabindex="0">
    <table class="table permission-grid" data-controller="permission-grid">
        <colgroup>
            <col />
            @foreach ($abilities as $ability)
                <col />
            @endforeach
        </colgroup>
        <thead>
            <tr>
                <td></td>
                @foreach ($abilities as $ability)
                    <th>{{ __('waterhole::system.ability-' . $ability) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach (Waterhole\Models\Group::where('id', '!=', Waterhole\Models\Group::ADMIN_ID)->get() as $group)
                <tr data-group-id="{{ $group->getKey() }}">
                    <th>
                        @if ($group->isCustom())
                            <x-waterhole::group-badge :group="$group" />
                        @else
                            {{ $group->name }}
                        @endif
                    </th>
                    @foreach ($abilities as $ability)
                        @if (($group->isGuest() && $ability !== 'view') || ($group->isMember() && $ability === 'moderate'))
                            <td></td>
                        @else
                            @php($blocked = $ability === 'view' && $blockedByParent($group))
                            <td class="choice-cell">
                                <label
                                    class="choice"
                                    id="permission-{{ $group->getKey() }}-{{ $ability }}"
                                >
                                    <input
                                        type="hidden"
                                        name="permissions[{{ $group->getMorphClass() }}:{{ $group->getKey() }}][{{ $ability }}]"
                                        value="0"
                                    />
                                    <input
                                        type="checkbox"
                                        name="permissions[{{ $group->getMorphClass() }}:{{ $group->getKey() }}][{{ $ability }}]"
                                        value="1"
                                        @checked(! $blocked && old("permissions.{$group->getMorphClass()}:{$group->getKey()}.$ability", $scope ? Waterhole::permissions()->can($group, $ability, $scope) : in_array($ability, $defaults)))
                                        @disabled($blocked)
                                        data-implied-by="
                                            @if ($group->isMember()) permissions[group:1][{{ $ability }}] @endif
                                            @if ($group->isCustom()) permissions[group:2][{{ $ability }}] @endif
                                        "
                                        data-depends-on="
                                            @if ($ability !== 'view') permissions[group:{{ $group->getKey() }}][view] @endif
                                        "
                                    />

                                    @if ($blocked)
                                        <ui-tooltip
                                            for="permission-{{ $group->getKey() }}-{{ $ability }}"
                                        >
                                            {{ __('waterhole::cp.permission-parent-required-message', ['parent' => $parent->content?->name]) }}
                                        </ui-tooltip>
                                    @endif
                                </label>
                            </td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

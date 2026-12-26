{{-- A blood group as a drop --}}
@props(['group'])
<svg {{ $attributes->class('drop') }} viewBox="0 0 48 60" role="img" aria-label="{{ __('Blood group :group', ['group' => $group]) }}">
    <path d="M24 2C17 13 4 25 4 39a20 20 0 0 0 40 0C44 25 31 13 24 2z"/>
    <text class="{{ strlen($group) > 2 ? 'long' : '' }}" x="24" y="46" text-anchor="middle">{{ App\Support\BloodGroup::label($group) }}</text>
</svg>

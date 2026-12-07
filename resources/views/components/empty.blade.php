@props(['icon' => 'package','title'])
<div class="panel empty"><span class="tile-icon"><x-icon :name="$icon" /></span><h2>{{ $title }}</h2>{{ $slot }}</div>

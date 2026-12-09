<section class="related-posts stack gap-md">
    <h2 class="h4">{{ __('waterhole::forum.related-posts-heading') }}</h2>

    <div class="card post-list">
        @foreach ($posts as $related)
            <x-waterhole::post-list-item :post="$related" />
        @endforeach
    </div>
</section>

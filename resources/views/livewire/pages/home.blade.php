<div>
    <x-home.hero :hero="$content['hero']" :banners="$banners" />
    <x-home.trust-strip :trust="$content['trust']" />
    <x-home.category-section :section="$content['categories']" :categories="$categories" />
    <x-home.product-section :row="$popular" />
    <x-home.product-section :row="$latest" />
    <x-home.promise-band :promise="$content['promise']" />
    <x-home.our-story :story="$content['story']" />
    <x-home.info-cards :info="$content['info']" />
</div>

<?php

namespace Tests\Feature\Storefront;

use App\Livewire\Pages\Blog\Show;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\BlogPostLike;
use App\Models\BlogPostMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BlogPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private BlogCategory $recipes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create(['name' => 'Rafiq Ahmed']);
        $this->recipes = BlogCategory::query()->create(['name' => 'Healthy Recipes', 'slug' => 'healthy-recipes', 'icon' => 'chef-hat', 'is_active' => true]);
    }

    public function test_blog_index_lists_published_posts_with_the_featured_post_first(): void
    {
        $this->publish('Shorshe ilish recipe', ['blog_category_id' => $this->recipes->id, 'is_featured' => true]);
        $this->publish('Why honey crystallizes');
        $this->publish('Unfinished draft', ['status' => 'draft']);
        $this->publish('Scheduled for next week', ['published_at' => now()->addWeek()]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('<title>Blog — Sundarbans Honey, Fish Guides &amp; Healthy Recipes | Mangrove Collection</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('blog').'">', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('Stories, guides &amp; recipes from the Sundarbans', false)
            ->assertSee('href="'.route('blog.category', 'healthy-recipes').'"', false)
            ->assertSeeInOrder(['<strong class="text-foreground">2</strong> articles', 'Shorshe ilish recipe', 'Why honey crystallizes'], false)
            ->assertDontSee('Unfinished draft')
            ->assertDontSee('Scheduled for next week');
    }

    public function test_old_category_query_url_redirects_permanently(): void
    {
        $this->get('/blog?category=healthy-recipes')
            ->assertStatus(301)
            ->assertRedirect(route('blog.category', 'healthy-recipes'));
    }

    public function test_search_and_tag_filters_narrow_the_listing_and_are_kept_out_of_search_engines(): void
    {
        $this->publish('Raw honey storage tips', ['tags' => ['honey']]);
        $this->publish('Choosing fresh hilsa', ['tags' => ['fish']]);

        $this->get('/blog?q=honey')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('Raw honey storage tips')
            ->assertDontSee('Choosing fresh hilsa');

        $this->get('/blog?tag=fish')
            ->assertOk()
            ->assertSee('Choosing fresh hilsa')
            ->assertDontSee('Raw honey storage tips');

        $this->get('/blog?q=nothing-like-this')
            ->assertOk()
            ->assertSee('No articles match');
    }

    public function test_listing_paginates_with_newer_and_older_links(): void
    {
        foreach (range(1, 13) as $day) {
            $this->publish("Article number {$day}", ['published_at' => now()->subDays($day)]);
        }

        $this->get('/blog')
            ->assertOk()
            ->assertSee('href="'.route('blog', ['page' => 2]).'"', false)
            ->assertDontSee('Article number 13');

        $this->get('/blog?page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('blog', ['page' => 2]).'">', false)
            ->assertSee('Article number 13')
            ->assertSee('Newer');
    }

    public function test_category_page_lists_only_that_categorys_posts(): void
    {
        $this->publish('Golda chingri malai curry', ['blog_category_id' => $this->recipes->id]);
        $this->publish('Life of Sundarban fishermen');

        $this->get(route('blog.category', 'healthy-recipes'))
            ->assertOk()
            ->assertSee('<title>Healthy Recipes — Blog | Mangrove Collection</title>', false)
            ->assertSee('Healthy Recipes: articles, tips and guides')
            ->assertSee('Golda chingri malai curry')
            ->assertDontSee('Life of Sundarban fishermen');

        $this->get(route('blog.category', 'missing'))->assertNotFound();
    }

    public function test_post_page_renders_content_gallery_and_article_seo(): void
    {
        $post = $this->publish('How to identify pure honey', [
            'blog_category_id' => $this->recipes->id,
            'excerpt' => 'Seven simple tests you can do at home.',
            'content' => '<h2>The water test</h2><p>Drop a spoon.</p><h2>The thumb test</h2><p>Press it.</p><h2>The flame test</h2><figure data-video data-src="https://youtu.be/dQw4w9WgXcQ"></figure>',
            'tags' => ['pure honey'],
            'views' => 41,
        ]);
        BlogPostMedia::query()->create(['blog_post_id' => $post->id, 'type' => 'image', 'url' => 'https://cdn.test/comb.jpg', 'caption' => 'Fresh comb']);
        $this->publish('Honey lemon ginger tea', ['blog_category_id' => $this->recipes->id]);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<title>How to identify pure honey | Mangrove Collection</title>', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="article:author" content="Rafiq Ahmed">', false)
            ->assertSee('<meta property="article:section" content="Healthy Recipes">', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('<h2 id="the-water-test">The water test</h2>', false)
            ->assertSee('href="#the-flame-test"', false)
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('Fresh comb')
            ->assertSee('41 views')
            ->assertSee('href="'.route('blog', ['tag' => 'pure honey']).'"', false)
            ->assertSee('Keep reading')
            ->assertSee('Honey lemon ginger tea')
            ->assertSee('Sign in to like, comment on and share this article.');
    }

    public function test_unpublished_or_unknown_posts_are_not_found(): void
    {
        $draft = $this->publish('Secret draft', ['status' => 'draft']);

        $this->get(route('blog.show', $draft->slug))->assertNotFound();
        $this->get(route('blog.show', 'no-such-post'))->assertNotFound();
    }

    public function test_a_view_is_counted_once_per_session(): void
    {
        $post = $this->publish('Counting views');

        Livewire::test(Show::class, ['slug' => $post->slug])
            ->call('recordView')
            ->call('recordView');

        $this->assertSame(1, $post->fresh()->views);
    }

    public function test_guests_are_sent_to_sign_in_before_liking_or_commenting(): void
    {
        $post = $this->publish('Guest reader');
        $login = route('login', ['redirect' => '/blog/'.$post->slug]);

        Livewire::test(Show::class, ['slug' => $post->slug])
            ->call('toggleLike')
            ->assertRedirect($login);

        Livewire::test(Show::class, ['slug' => $post->slug])
            ->set('commentBody', 'Lovely article')
            ->call('postComment')
            ->assertRedirect($login);

        $this->assertDatabaseCount('blog_post_likes', 0);
        $this->assertDatabaseCount('blog_comments', 0);
    }

    public function test_signed_in_readers_can_like_and_unlike(): void
    {
        $post = $this->publish('Likeable');
        $reader = User::factory()->create();

        $page = Livewire::actingAs($reader)->test(Show::class, ['slug' => $post->slug])
            ->call('toggleLike')
            ->assertSee('Unlike this article');

        $this->assertTrue(BlogPostLike::query()->where('blog_post_id', $post->id)->where('user_id', $reader->id)->exists());

        $page->call('toggleLike')->assertSee('Like this article');
        $this->assertDatabaseCount('blog_post_likes', 0);
    }

    public function test_signed_in_readers_can_comment_and_delete_only_their_own_comments(): void
    {
        $post = $this->publish('Talk about it');
        $reader = User::factory()->create(['name' => 'Nusrat']);
        $other = BlogComment::query()->create(['blog_post_id' => $post->id, 'user_id' => $this->author->id, 'body' => 'Author reply']);

        $page = Livewire::actingAs($reader)->test(Show::class, ['slug' => $post->slug])
            ->set('commentBody', 'x')
            ->call('postComment')
            ->assertHasErrors(['commentBody' => 'min'])
            ->set('commentBody', '<script>alert(1)</script>')
            ->call('postComment')
            ->assertHasErrors('commentBody')
            ->set('commentBody', "Made it tonight.\r\n\r\n\r\n\r\nDelicious!")
            ->call('postComment')
            ->assertHasNoErrors()
            ->assertSet('commentBody', '')
            ->assertDispatched('toast', type: 'success', message: 'Thanks! Your comment is posted.')
            ->assertSee('Made it tonight.');

        $mine = BlogComment::query()->where('user_id', $reader->id)->sole();
        $this->assertSame("Made it tonight.\n\nDelicious!", $mine->body);

        $page->call('deleteComment', $other->id)
            ->assertDispatched('toast', type: 'error');
        $this->assertModelExists($other);

        $page->call('deleteComment', $mine->id)
            ->assertDispatched('toast', type: 'success', message: 'Comment deleted.');
        $this->assertModelMissing($mine);
    }

    public function test_hidden_comments_are_not_shown_and_more_can_be_loaded(): void
    {
        $post = $this->publish('Busy thread');
        BlogComment::query()->create(['blog_post_id' => $post->id, 'user_id' => $this->author->id, 'body' => 'Moderated away', 'is_hidden' => true]);
        foreach (range(1, 11) as $n) {
            BlogComment::query()->create(['blog_post_id' => $post->id, 'user_id' => $this->author->id, 'body' => "Comment {$n}", 'created_at' => now()->subMinutes(20 - $n)]);
        }

        Livewire::test(Show::class, ['slug' => $post->slug])
            ->assertDontSee('Moderated away')
            ->assertSee('(11)')
            ->assertDontSee('>Comment 1</p>', false)
            ->assertSee('Show more comments')
            ->call('loadMoreComments')
            ->assertSee('>Comment 1</p>', false)
            ->assertDontSee('Show more comments');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function publish(string $title, array $attributes = []): BlogPost
    {
        return BlogPost::query()->create([
            'author_id' => $this->author->id,
            'title' => $title,
            'excerpt' => null,
            'content' => '<p>'.$title.' body.</p>',
            'status' => 'published',
            'published_at' => now()->subDay(),
            'views' => 0,
            ...$attributes,
        ]);
    }
}

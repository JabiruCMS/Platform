<?php

namespace Tests\Feature\Smoke;

use Cartalyst\Sentinel\Laravel\Facades\Sentinel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Media\Entities\File;
use Modules\Page\Entities\Page;
use Modules\User\Repositories\UserRepository;
use Tests\TestCase;

/**
 * Critical path: an administrator logs in (Sentinel), the admin pages render, a CMS page can be edited
 * and media upload works.
 */
class AdminTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'smoke-test-admin@example.com';
    private const PASSWORD = 'smoke-test-password';

    protected bool $bootInAdministration = true;

    protected function setUp(): void
    {
        parent::setUp();

        app(UserRepository::class)->createWithRoles(
            ['email' => self::EMAIL, 'password' => self::PASSWORD, 'first_name' => 'Smoke', 'last_name' => 'Admin'],
            [Sentinel::findRoleBySlug('admin')->id],
            true
        );
    }

    public function test_admin_can_log_in(): void
    {
        // the platform sends users to the dashboard after login (config/asgard/user/config.php)
        $this->logIn()->assertRedirect(route('dashboard.index'));

        $this->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('Smoke');

        $this->assertNoErrorsLogged();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post(route('login.post'), ['email' => self::EMAIL, 'password' => 'wrong'])
            ->assertRedirect();

        $this->get(route('dashboard.index'))->assertRedirect();
    }

    public function test_all_admin_menu_pages_render(): void
    {
        $this->logIn();
        $links = $this->adminLinks($this->get(route('dashboard.index'))->assertOk()->getContent());
        $this->assertGreaterThan(10, count($links), 'The admin menu should list the module pages');

        $failures = [];
        foreach ($links as $path) {
            $status = $this->followingRedirects()->get($path)->getStatusCode();
            if ($status !== 200) {
                $failures[] = "{$status} {$path}";
            }
        }

        $this->assertSame([], $failures, 'Admin menu pages must end in a 200');
    }

    public function test_page_edit_saves_title(): void
    {
        $this->logIn();
        $page = Page::query()->where('is_home', 1)->firstOrFail();
        $locale = $page->translations->first()->locale;
        $translation = $page->translate($locale);

        // the edit screen is a Vue app: it loads the page and saves it through the API with the user's token
        $this->get(route('admin.page.page.edit', $page))->assertOk();
        $api = $this->withHeader('Authorization', 'Bearer ' . $this->apiToken());

        $api->post(route('api.page.page.find', $page))
            ->assertOk()
            ->assertJsonPath("data.{$locale}.title", $translation->title);

        $api->post(route('api.page.page.update', $page), [
            'template' => $page->template,
            'is_home' => 1,
            $locale => [
                'title' => 'Smoke test page',
                'slug' => $translation->slug,
                'status' => 1,
                'body' => $translation->body,
            ],
        ])->assertOk()->assertJson(['errors' => false]);

        $this->assertSame('Smoke test page', Page::findOrFail($page->id)->translate($locale)->title);
        $this->assertNoErrorsLogged();
    }

    public function test_media_upload_stores_file_and_thumbnails(): void
    {
        $disk = Storage::fake(config('asgard.media.config.filesystem'));
        $this->logIn();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->apiToken())
            ->post(route('api.media.store'), [
                'file' => UploadedFile::fake()->image('smoke-test.jpg', 1200, 800),
                'parent_id' => 0,   // root folder, as the admin UI sends it
            ])
            ->assertOk();

        // with the "local" disk, media live under public/ (e.g. public/assets/media/smoke-test.jpg)
        $file = File::findOrFail($response->json('id'));
        $original = 'public' . $file->path->getRelativeUrl();
        $disk->assertExists($original);

        // thumbnails are generated on upload (Intervention Image), e.g. smoke-test_smallThumb.jpg
        $thumbnails = preg_grep('/smoke-test_\w+Thumb\.jpg$/', $disk->allFiles(dirname($original)));
        $this->assertNotEmpty($thumbnails, 'Thumbnails should be generated on upload');
        $this->assertNoErrorsLogged();
    }

    /**
     * The admin JS calls the API with the user's token from the admin layout's meta tag.
     */
    private function apiToken(): string
    {
        preg_match('/name="user-api-token" content="([^"]+)"/', $this->get(route('dashboard.index'))->getContent(), $token);
        $this->assertNotEmpty($token[1] ?? null, 'Admin layout should expose the API token');

        return $token[1];
    }

    private function logIn()
    {
        return $this->post(route('login.post'), ['email' => self::EMAIL, 'password' => self::PASSWORD]);
    }

    /**
     * Admin page links (paths) from an HTML document, without logout and duplicates.
     *
     * @return array<int, string>
     */
    private function adminLinks(string $html): array
    {
        preg_match_all('/href="([^"#]+)"/', $html, $matches);
        // /backend/..., or /en/backend/... when the locale is in every URL
        $pattern = '#^(/[a-z]{2})?/' . preg_quote(config('asgard.core.core.admin-prefix'), '#') . '(/|$)#';

        return collect($matches[1])
            ->map(fn (string $href) => parse_url(html_entity_decode($href), PHP_URL_PATH))
            ->filter(fn (?string $path) => $path && preg_match($pattern, $path))
            ->reject(fn (string $path) => str_contains($path, 'logout'))
            ->unique()
            ->values()
            ->all();
    }
}

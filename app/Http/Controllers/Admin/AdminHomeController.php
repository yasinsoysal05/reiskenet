<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Traits\AdminInfoServerTrait;

use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Models\Notification;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\Period;
use App\Support\AnalyticsSnapshot;
use App\Models\Setting;
use App\Models\Module;
use App\Models\Language;
use App\Models\Allpages;
use GuzzleHttp\Client;
use Throwable;
use Illuminate\Support\Facades\Session;

class AdminHomeController extends Controller
{
    use AdminInfoServerTrait;

    /** Karşılama paneli: günlük işler (başvurular, taslaklar, içeriği boş sayfalar) ve kısayollar. */
  public function index()
  {
    $lang = \App\Support\Locales::admin();
    $pages = Page::query()->where('language_code', $lang);
    $allPosts = Post::query()->where('language_code', $lang);
    $posts = Post::query()->where('language_code', $lang)->where('type', \App\Support\PostKind::NEWS);
    $products = \App\Models\Product::query()->where('language_code', $lang);

    $allPages = (clone $pages)->get(['id', 'title', 'type', 'status', 'blocks', 'updated_at', 'parent_id', 'pageslug_id', 'language_code', 'user_id']);
    $drafts = $allPages->filter(fn (Page $p) => $p->status !== 'active' && $p->type !== 'home');
    $empty = $allPages->filter(fn (Page $p) => $p->status === 'active' && $p->hasNoContent());

    $unpublishedHomes = collect(\App\Support\Locales::all())
      ->reject(fn ($code) => $code === $lang)
      ->map(fn ($code) => [
        'code' => $code,
        'home' => Page::query()->where('type', 'home')->where('language_code', $code)->first(),
      ])
      ->filter(fn ($row) => $row['home'] && $row['home']->status !== 'active')
      ->values();

    return view('admin.home', [
      'lang' => $lang,
      'user' => auth()->user(),
      'pageStats' => ['total' => $allPages->count(), 'draft' => $drafts->count(), 'empty' => $empty->count()],
      'postStats' => ['total' => (clone $posts)->count(), 'draft' => (clone $posts)->where('status', '!=', 'active')->count()],
      'productStats' => ['total' => (clone $products)->count(), 'draft' => (clone $products)->where('status', '!=', 'active')->count()],
      'contactStats' => [
        'unread' => \App\Models\Contact::query()->unread()->count(),
        'week' => \App\Models\Contact::query()->where('created_at', '>=', now()->subDays(7))->count(),
        'total' => \App\Models\Contact::count(),
      ],
      'mediaCount' => \App\Models\Media::query()->count(), // küçük resim dosyaları sayılmaz
      'mediaTotalSize' => $this->getSizeAllFiles(),
      'latestContacts' => \App\Models\Contact::query()->latest()->limit(6)->get(),
      'recentPages' => (clone $pages)->with('pageslug', 'parent.pageslug')->latest('updated_at')->limit(6)->get(),
      'latestPosts' => (clone $allPosts)->inOwnLanguage()->with('category')->latest('created_at')->limit(5)->get(),
      'draftPages' => $drafts->sortByDesc('updated_at')->take(5)->values(),
      'emptyPages' => $empty->take(5)->values(),
      'unpublishedHomes' => $unpublishedHomes,
      'trashCount' => Page::onlyTrashed()->count() + Post::onlyTrashed()->count() + \App\Models\Product::onlyTrashed()->count(),
      'analyticsReady' => AnalyticsSnapshot::configured(),
    ]);
  }

  public function VisitorsAndPageViews()
    {
        $OperatingSystems = AnalyticsSnapshot::safe(fn () => Analytics::fetchTopOperatingSystems(Period::days(30), 10));
        $fetchVisitorsAndPageViews = AnalyticsSnapshot::safe(fn () => Analytics::fetchVisitorsAndPageViews(Period::days(30), 100));

        $totalPageViews = (int) $fetchVisitorsAndPageViews->sum('screenPageViews');
        $totalActiveUsers = (int) $fetchVisitorsAndPageViews->sum('activeUsers');
        $totalOsViews = (int) $OperatingSystems->sum('screenPageViews');

        $pages = $fetchVisitorsAndPageViews->values()->map(function ($row) use ($totalPageViews) {
            $views = (int) ($row['screenPageViews'] ?? 0);
            $users = (int) ($row['activeUsers'] ?? 0);

            return [
                'title' => $row['pageTitle'] ?? __('admin.AnalyticsUnknown'),
                'views' => $views,
                'users' => $users,
                'percent' => $totalPageViews > 0 ? round($views / $totalPageViews * 100, 1) : 0,
            ];
        });

        $operatingSystems = $OperatingSystems->values()->map(function ($row) use ($totalOsViews) {
            $name = $row['operatingSystem'] ?? '';
            $views = (int) ($row['screenPageViews'] ?? 0);
            $meta = \App\Helpers\AnalyticsUiHelper::osMeta($name);

            return array_merge($meta, [
                'views' => $views,
                'percent' => $totalOsViews > 0 ? round($views / $totalOsViews * 100, 1) : 0,
            ]);
        });

        $chartPages = $pages->take(8);
        $pageChartLabels = $chartPages->pluck('title')->map(function ($title) {
            return \Illuminate\Support\Str::limit($title, 36);
        })->values()->all();
        $pageChartViews = $chartPages->pluck('views')->values()->all();
        $pageChartUsers = $chartPages->pluck('users')->values()->all();

        return view('admin.analytics.VisitorsAndPageViewsweb')
            ->with('pages', $pages)
            ->with('operatingSystems', $operatingSystems)
            ->with('totalPageViews', $totalPageViews)
            ->with('totalActiveUsers', $totalActiveUsers)
            ->with('totalOsViews', $totalOsViews)
            ->with('pageChartLabels', $pageChartLabels)
            ->with('pageChartViews', $pageChartViews)
            ->with('pageChartUsers', $pageChartUsers)
            ->with('OperatingSystems', $OperatingSystems)
            ->with('fetchVisitorsAndPageViews', $fetchVisitorsAndPageViews);
    }
    public function TotalVisitorsAndPageViews()
    {
        $TotalVisitorsAndPageViews = AnalyticsSnapshot::safe(fn () => Analytics::fetchTotalVisitorsAndPageViews(Period::days(30), 100));
        $dates = [];
        foreach ($TotalVisitorsAndPageViews as $key => $value) {
            # code...
            $dates[$key] = date_format($value['date'], "m-d");
        }
        $values = [];
        foreach ($TotalVisitorsAndPageViews as $key => $value) {
            # code...
            $values[$key] = $value['screenPageViews'];
        }
        $dates = array_reverse($dates);
        $values = array_reverse($values);
        // dd($dates);
        return view('admin.analytics.TotalVisitorsAndPageViews')
            ->with('dates',  $dates)
            ->with('values', $values)
            ->with('TotalVisitorsAndPageViews', $TotalVisitorsAndPageViews);
    }
    public function TopReferrers()
    {
        $TopReferrers = AnalyticsSnapshot::safe(fn () => Analytics::fetchTopReferrers(Period::days(30), 10));
        $TopBrowsers = AnalyticsSnapshot::safe(fn () => Analytics::fetchTopBrowsers(Period::days(30), 10));

        $totalReferrerViews = (int) $TopReferrers->sum('screenPageViews');
        $totalBrowserViews = (int) $TopBrowsers->sum('screenPageViews');

        $referrers = $TopReferrers->values()->map(function ($row) use ($totalReferrerViews) {
            $url = $row['pageReferrer'] ?? '';
            $views = (int) ($row['screenPageViews'] ?? 0);

            return [
                'url' => $url,
                'host' => \App\Helpers\AnalyticsUiHelper::referrerHost($url),
                'favicon' => \App\Helpers\AnalyticsUiHelper::referrerFaviconUrl($url),
                'views' => $views,
                'percent' => $totalReferrerViews > 0 ? round($views / $totalReferrerViews * 100, 1) : 0,
                'is_direct' => in_array($url, ['(direct)', '(not set)', ''], true),
            ];
        });

        $browsers = $TopBrowsers->values()->map(function ($row) use ($totalBrowserViews) {
            $name = $row['browser'] ?? '';
            $views = (int) ($row['screenPageViews'] ?? 0);
            $meta = \App\Helpers\AnalyticsUiHelper::browserMeta($name);

            return array_merge($meta, [
                'views' => $views,
                'percent' => $totalBrowserViews > 0 ? round($views / $totalBrowserViews * 100, 1) : 0,
            ]);
        });

        $pageReferrer = $referrers->pluck('host')->values()->all();
        $screenPageViews = $referrers->pluck('views')->values()->all();

        return view('admin.analytics.TopReferrers')
            ->with('pageReferrer', $pageReferrer)
            ->with('screenPageViews', $screenPageViews)
            ->with('referrers', $referrers)
            ->with('browsers', $browsers)
            ->with('totalReferrerViews', $totalReferrerViews)
            ->with('totalBrowserViews', $totalBrowserViews)
            ->with('TopBrowsers', $TopBrowsers);
    }
    public function MostVisitedPages()
    {
        $MostVisitedPages = AnalyticsSnapshot::safe(fn () => Analytics::fetchMostVisitedPages(Period::days(30), 100));
        $OperatingSystems = AnalyticsSnapshot::safe(fn () => Analytics::fetchTopOperatingSystems(Period::days(30), 10));

        $totalPageViews = (int) $MostVisitedPages->sum('screenPageViews');
        $totalOsViews = (int) $OperatingSystems->sum('screenPageViews');

        $pages = $MostVisitedPages->values()->map(function ($row) use ($totalPageViews) {
            $url = $row['fullPageUrl'] ?? '';
            $views = (int) ($row['screenPageViews'] ?? 0);

            return [
                'title' => $row['pageTitle'] ?? __('admin.AnalyticsUnknown'),
                'url' => $url,
                'href' => \App\Helpers\AnalyticsUiHelper::pageHref($url),
                'host' => \App\Helpers\AnalyticsUiHelper::pageHost($url),
                'favicon' => \App\Helpers\AnalyticsUiHelper::referrerFaviconUrl($url),
                'views' => $views,
                'percent' => $totalPageViews > 0 ? round($views / $totalPageViews * 100, 1) : 0,
            ];
        });

        $operatingSystems = $OperatingSystems->values()->map(function ($row) use ($totalOsViews) {
            $name = $row['operatingSystem'] ?? '';
            $views = (int) ($row['screenPageViews'] ?? 0);
            $meta = \App\Helpers\AnalyticsUiHelper::osMeta($name);

            return array_merge($meta, [
                'views' => $views,
                'percent' => $totalOsViews > 0 ? round($views / $totalOsViews * 100, 1) : 0,
            ]);
        });

        $chartPages = $pages->take(8);
        $pageChartLabels = $chartPages->pluck('title')->map(function ($title) {
            return \Illuminate\Support\Str::limit($title, 36);
        })->values()->all();
        $pageChartViews = $chartPages->pluck('views')->values()->all();

        return view('admin.analytics.MostVisitedPages')
            ->with('pages', $pages)
            ->with('operatingSystems', $operatingSystems)
            ->with('totalPageViews', $totalPageViews)
            ->with('totalOsViews', $totalOsViews)
            ->with('pageChartLabels', $pageChartLabels)
            ->with('pageChartViews', $pageChartViews)
            ->with('MostVisitedPages', $MostVisitedPages)
            ->with('OperatingSystems', $OperatingSystems);
    }

    public function GetPageStatus()
    {
        $base_lang = Language::getBaseLanguage();
        // Session::put('locale', $base_lang);
        Allpages::get()->each->delete();
        $sitemapItems = collect();

        $modules = Module::where('status', 'active')->where('route_available', true)->get();

        foreach ($modules as $module) {
            $model = Module::getModel($module->type);
            $items = $model->where('status', 'active')->get();
            // 404 sayfası içerik değildir: adresi zaten 404 verir.
            $sitemapItems = $sitemapItems->concat($items->reject(fn ($item) => $item instanceof Page && $item->type === 'not_found'));
        }
        foreach ($sitemapItems as $sitemapItem) {

            $client = new Client();
            $statusCode = 200;
            try {
                $res = $client->get(url(\App\Support\Locales::url($sitemapItem)));
                $statusCode =  $res->getStatusCode();
            } catch (Throwable $th) {
                $statusCode = $th->getCode();
            }
            $page = new Allpages;
            $page->title = $sitemapItem->title;
            $page->url = url(\App\Support\Locales::url($sitemapItem));
            $page->status_code =  $statusCode;
            $page->save();
        }

        return redirect(route('GetAllPage'))->with('success', __('admin.TestCreated'));
    }

    public function GetAllPage()
    {
        $sitemapItems = Allpages::get();
        return view('admin.analytics.GetAllPage')
            ->with('sitemapItems', $sitemapItems);
    }
}

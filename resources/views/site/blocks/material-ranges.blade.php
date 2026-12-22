@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container mat-wrap">
@include('site.partials.section-head', ['style' => 'simple'])
@include('site.partials.material-bars', ['wide' => true, 'title' => ''])
</div>
</section>

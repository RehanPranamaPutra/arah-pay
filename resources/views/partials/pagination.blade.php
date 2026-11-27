@if ($paginator->hasPages())
  <div class="panel-body toolbar" style="padding-top:12px">
    @if ($paginator->onFirstPage())
      <span class="btn gray">‹ Sebelumnya</span>
    @else
      <a class="btn" href="{{ $paginator->previousPageUrl() }}">‹ Sebelumnya</a>
    @endif
    <span class="hint" style="margin:0">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
      <a class="btn" href="{{ $paginator->nextPageUrl() }}">Berikutnya ›</a>
    @else
      <span class="btn gray">Berikutnya ›</span>
    @endif
  </div>
@endif

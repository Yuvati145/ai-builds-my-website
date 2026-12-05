<?php

namespace App\Jobs;

use App\Models\Business;
use App\Services\DocumentExtractor;
use App\Services\ResearchService;
use App\Services\WebsiteGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Pipeline: read documents -> read links + web research (dossier) -> AI writes the site. */
class GenerateWebsiteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(public int $businessId, public bool $refreshResearch = true)
    {
    }

    public function handle(DocumentExtractor $extractor, ResearchService $research, WebsiteGenerator $generator): void
    {
        $b = Business::findOrFail($this->businessId);

        try {
            $b->update(['status' => 'processing', 'error' => null]);

            if ($this->refreshResearch || !$b->dossier) {
                $this->step($b, 'Reading your documents and photos…');
                $described = 0;
                foreach ($b->documents()->where('status', 'pending')->get() as $doc) {
                    $isImage = $doc->kind === 'image';
                    $extractor->process($doc, $isImage ? $described++ < config('aibuilder.limits.max_images_described') : true);
                    if ($isImage && $doc->status === 'pending') {
                        $doc->update(['status' => 'processed']); // image kept, not described
                    }
                }

                $this->step($b, 'Reading your links and searching the web…');
                $research->buildDossier($b->fresh());
            }

            $this->step($b, 'Writing your website with AI…');
            $generator->generateAll($b->fresh());

            $b->update(['status' => 'ready', 'progress_message' => 'Your website is ready.']);
        } catch (\Throwable $e) {
            report($e);
            $this->failed($e);
        }
    }

    public function failed(\Throwable $e): void
    {
        Business::whereKey($this->businessId)->update([
            'status'           => 'failed',
            'progress_message' => null,
            'error'            => Str::limit($e->getMessage(), 500),
        ]);
    }

    private function step(Business $b, string $message): void
    {
        $b->update(['progress_message' => $message]);
    }
}

<?php

namespace App\Jobs;

class LiveSyncJob extends SyncMT5DataJob
{
    // Explicit class for the live incremental pipeline.
    // It intentionally inherits latest-wins/coalescing behaviour from SyncMT5DataJob.
}

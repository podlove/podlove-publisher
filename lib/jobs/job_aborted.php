<?php

namespace Podlove\Jobs;

/** A queued job cannot continue and should be removed without running its completion hooks. */
class JobAborted extends \RuntimeException {}

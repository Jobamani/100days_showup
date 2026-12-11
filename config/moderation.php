<?php

return [
    'auto_hide_threshold' => 3,      // distinct eligible open reports that hide content
    'min_reporter_age_days' => 1,    // younger accounts do not count (brigading)
    'daily_report_cap' => 20,        // reports one user may file per rolling 24 hours
];
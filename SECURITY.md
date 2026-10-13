# Security

Please report security problems in llms.txt for WHMCS privately, through a GitHub security advisory on this repository (Security > Report a vulnerability), rather than in a public issue. Include the module version, the WHMCS and PHP versions, and steps to reproduce.

Reports are acknowledged as soon as possible and a fix is published with a changelog entry once it is ready. The module writes only `llms.txt` in its output directory and its own `mod_llmstxt_state` table, and reads only public catalogue, announcement and knowledgebase data; a report showing it writing elsewhere or publishing non-public data is treated as high priority.

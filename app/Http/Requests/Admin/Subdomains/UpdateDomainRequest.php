<?php

namespace Pterodactyl\Http\Requests\Admin\Subdomains;

class UpdateDomainRequest extends StoreDomainRequest
{
    // Inherits all validation from StoreDomainRequest
    // The unique rule for 'domain' will automatically exclude the current domain
}
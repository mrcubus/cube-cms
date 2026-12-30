# Third-party software

CUBE CMS contains the following software by other authors. It remains under its own licenses. The additional permission in
[LICENSE-EXCEPTION.md](LICENSE-EXCEPTION.md) does not apply to it.

| Software | Version | Location | Copyright | License |
|---|---|---|---|---|
| [CKEditor 5](https://github.com/ckeditor/ckeditor5/tree/v49.3.2) | 49.3.2 | `admin/js/ckeditor5/` | CKSource Holding sp. z o.o. | GPL 2 or later, used here under [GPL 3](licenses/GPL-3.0.txt); details in [LICENSE-ckeditor5.md](admin/js/ckeditor5/LICENSE-ckeditor5.md) |
| [The Password Meter](http://www.passwordmeter.com/) | 2010-05-03 | `admin/function/function.cbPasswordStrength.php` (ported to PHP and modified) | 2007 Jeff Todnem | GPL 2 or later, used here under [GPL 3](licenses/GPL-3.0.txt) |
| [PHPMailer](https://github.com/PHPMailer/PHPMailer) | 7.5.0 | `admin/include/phpmailer/` | Marcus Bointon, Jim Jagielski, Andy Prevost, Brent R. Matzelle | [LGPL 2.1](licenses/LGPL-2.1.txt) |
| [PDF.js](https://github.com/mozilla/pdf.js) | 6.5.438 | `admin/js/pdfjs/` | 2024 Mozilla Foundation | [Apache 2.0](admin/js/pdfjs/LICENSE) |
| [Ace](https://github.com/ajaxorg/ace) | 1.32.7 | `admin/js/ace/` | 2010 Ajax.org B.V. | BSD 3-Clause, see below |
| [PHP-JWT](https://github.com/firebase/php-jwt) | 6.11.1 | `admin/api/v2/vendor/firebase/php-jwt/` | 2011 Neuman Vong | [BSD 3-Clause](admin/api/v2/vendor/firebase/php-jwt/LICENSE) |
| [Composer autoloader](https://github.com/composer/composer) | – | `admin/api/v2/vendor/composer/` | Nils Adermann, Jordi Boggiano | [MIT](admin/api/v2/vendor/composer/LICENSE) |
| [QR Code Generator](https://github.com/kazuhikoarase/qrcode-generator) | – | `admin/js/qrcode/` | 2009 Kazuhiko Arase | [MIT](admin/js/qrcode/LICENSE) |
| [jQuery](https://github.com/jquery/jquery) | 3.7.1 | `admin/js/jquery-3.7.1.min.js` | OpenJS Foundation and other contributors, https://openjsf.org/ | MIT, see below |
| [jQuery UI](https://github.com/jquery/jquery-ui) | 1.14.2 | `admin/js/jquery-ui.min.js` | OpenJS Foundation and other contributors, https://openjsf.org/ | MIT, see below |
| [Featherlight](https://github.com/noelboss/featherlight) | 1.7.13 | `admin/js/featherlight.js`, `admin/css/featherlight.css` | 2018 Noël Raoul Bossart | MIT, see below |
| [IMask](https://github.com/uNmAnNeR/imaskjs) | – | `admin/js/imask.js` | 2016 uNmAnNeR | MIT, see below |
| [Sortable](https://github.com/SortableJS/Sortable) | 1.15.0 | `admin/js/Sortable.min.js` | 2019 All contributors to Sortable | MIT, see below |
| [Leaflet](https://github.com/Leaflet/Leaflet) | 1.9.4 | `admin/js/leaflet/` | 2010-2023 Volodymyr Agafonkin, 2010-2011 CloudMade | [BSD 2-Clause](admin/js/leaflet/LICENSE) |
| [Roboto](https://github.com/googlefonts/roboto-classic) | Google Fonts v51 | `admin/css/fonts/` | 2011 The Roboto Project Authors | [SIL OFL 1.1](admin/css/fonts/OFL.txt) |
| [Roboto Mono](https://github.com/googlefonts/robotomono) | Google Fonts v31 | `admin/css/fonts/` | 2015 The Roboto Mono Project Authors | [SIL OFL 1.1](admin/css/fonts/OFL.txt) |
| [Tabler Icons](https://github.com/tabler/tabler-icons) | – | `admin/img/icon/`, `admin/img/badge-*.svg`, icons in the templates | 2020-2026 Paweł Kuna | MIT, see below |

Not included, but loaded from another server by the administration area: map tiles (© OpenStreetMap contributors).

## MIT License

Applies to jQuery, jQuery UI, Featherlight, IMask, Sortable and Tabler Icons, each with the copyright notice named above.

```
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

## BSD 3-Clause License (Ace)

```
Copyright (c) 2010, Ajax.org B.V.
All rights reserved.

Redistribution and use in source and binary forms, with or without
modification, are permitted provided that the following conditions are met:
    * Redistributions of source code must retain the above copyright
      notice, this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright
      notice, this list of conditions and the following disclaimer in the
      documentation and/or other materials provided with the distribution.
    * Neither the name of Ajax.org B.V. nor the
      names of its contributors may be used to endorse or promote products
      derived from this software without specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE
DISCLAIMED. IN NO EVENT SHALL AJAX.ORG B.V. BE LIABLE FOR ANY
DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES
(INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES;
LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND
ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
(INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS
SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
```

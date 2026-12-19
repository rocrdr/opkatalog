<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

function content_map(): void
{
    $mapEmbedUrl = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d313406.7368378086!2d9.664341634857882!3d52.14359565595091!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47baafa9eed1ca23%3A0x8eeec1f5e47183d2!2sHildesheim!5e0!3m2!1sde!2sde!4v1478429684629';
    $mapExternalUrl = 'https://www.google.com/maps/search/?api=1&query=Hildesheim';
    ?>
    <div class="mb-4">
        <h3 class="h5 fw-bold text-primary mb-3">Angaben gemäß § 5 DDG</h3>
        <p class="mb-2">
            <strong>Dr. med. Christian Rosch, M.Sc.</strong><br>
            Facharzt für Orthopädie und Unfallchirurgie<br>
            Zusatzbezeichnung Medizinische Informatik<br>
            Barienroder Str. 28<br>
            31139 Hildesheim
        </p>

        <h4 class="h6 fw-bold text-primary mt-4 mb-2">Kontakt</h4>
        <div class="table-responsive">
            <table class="table table-sm table-borderless mb-3">
                <tbody>
                <tr>
                    <th scope="row" class="ps-0" style="width: 90px;">Telefon:</th>
                    <td><a href="tel:+4951213063059">05121-3063059</a></td>
                </tr>
                <tr>
                    <th scope="row" class="ps-0">E-Mail:</th>
                    <td><a href="mailto:kontakt@opkatalog.de">kontakt[at]opkatalog.de</a></td>
                </tr>
                <tr>
                    <th scope="row" class="ps-0">LinkedIn:</th>
                    <td>
                        <a href="https://www.linkedin.com/in/christian-rosch" target="_blank" rel="noopener noreferrer">
                            Profil von Christian Rosch anzeigen
                        </a>
                    </td>
                </tr>
                <tr>
                    <th scope="row" class="ps-0">GitHub:</th>
                    <td>
                        <a href="https://github.com/rocrdr/opkatalog" target="_blank" rel="noopener noreferrer">
                            Quellcode auf GitHub anzeigen
                        </a>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <h4 class="h6 fw-bold text-primary mb-2">Standort (Hildesheim)</h4>
        <div id="op-map-container" class="op-map-placeholder d-flex flex-column justify-content-center align-items-center text-center p-4">
            <p class="fw-semibold mb-2">Externe Karte (Google Maps)</p>
            <p class="small text-muted mb-3">
                Zum Schutz Ihrer Privatsphäre wird Google Maps erst nach Ihrem Klick geladen.
                Dabei können Daten (z. B. Ihre IP-Adresse) an Google übertragen werden.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <button type="button" class="btn btn-primary btn-sm"
                        data-load-map
                        data-map-target="op-map-container"
                        data-map-src="<?php echo e($mapEmbedUrl); ?>">
                    Google Maps laden
                </button>
                <a class="btn btn-outline-secondary btn-sm"
                   href="<?php echo e($mapExternalUrl); ?>"
                   target="_blank" rel="noopener noreferrer">
                    In Google Maps öffnen
                </a>
            </div>
        </div>
    </div>
    <?php
}

function content_image(): void
{
    ?>
    <ul class="nav nav-tabs mb-3 no-print" id="legalTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-impressum-btn" data-bs-toggle="tab"
                    data-bs-target="#tab-impressum" type="button" role="tab"
                    aria-controls="tab-impressum" aria-selected="true">Impressum</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-datenschutz-btn" data-bs-toggle="tab"
                    data-bs-target="#tab-datenschutz" type="button" role="tab"
                    aria-controls="tab-datenschutz" aria-selected="false">Datenschutz</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-lizenzen-btn" data-bs-toggle="tab"
                    data-bs-target="#tab-lizenzen" type="button" role="tab"
                    aria-controls="tab-lizenzen" aria-selected="false">Lizenzen</button>
        </li>
    </ul>

    <div class="tab-content" id="legalTabsContent">
        <div class="tab-pane fade show active" id="tab-impressum" role="tabpanel" aria-labelledby="tab-impressum-btn">
            <h3 class="h5 fw-bold text-primary mb-3">Haftungsausschluss (Disclaimer)</h3>

            <h4 class="h6 fw-semibold">Haftung für Inhalte</h4>
            <p class="small">
                Als Diensteanbieter sind wir gemäß § 7 Abs. 1 DDG für eigene Inhalte auf diesen Seiten nach den allgemeinen
                Gesetzen verantwortlich. Nach §§ 8 bis 10 DDG sind wir als Diensteanbieter jedoch nicht verpflichtet,
                übermittelte oder gespeicherte fremde Informationen zu überwachen oder nach Umständen zu forschen, die auf
                eine rechtswidrige Tätigkeit hinweisen. Verpflichtungen zur Entfernung oder Sperrung der Nutzung von
                Informationen nach den allgemeinen Gesetzen bleiben hiervon unberührt. Eine diesbezügliche Haftung ist jedoch
                erst ab dem Zeitpunkt der Kenntnis einer konkreten Rechtsverletzung möglich. Bei Bekanntwerden von
                entsprechenden Rechtsverletzungen werden wir diese Inhalte umgehend entfernen.
            </p>

            <h4 class="h6 fw-semibold">Haftung für Links</h4>
            <p class="small">
                Unser Angebot enthält Links zu externen Webseiten Dritter, auf deren Inhalte wir keinen Einfluss haben. Deshalb
                können wir für diese fremden Inhalte auch keine Gewähr übernehmen. Für die Inhalte der verlinkten Seiten ist
                stets der jeweilige Anbieter oder Betreiber der Seiten verantwortlich. Die verlinkten Seiten wurden zum
                Zeitpunkt der Verlinkung auf mögliche Rechtsverstöße überprüft. Rechtswidrige Inhalte waren zum Zeitpunkt der
                Verlinkung nicht erkennbar. Eine permanente inhaltliche Kontrolle der verlinkten Seiten ist jedoch ohne
                konkrete Anhaltspunkte einer Rechtsverletzung nicht zumutbar. Bei Bekanntwerden von Rechtsverletzungen werden
                wir derartige Links umgehend entfernen.
            </p>

            <h4 class="h6 fw-semibold">Urheberrecht</h4>
            <p class="small mb-0">
                Die durch die Seitenbetreiber erstellten Inhalte und Werke auf diesen Seiten unterliegen dem deutschen
                Urheberrecht. Die Vervielfältigung, Bearbeitung, Verbreitung und jede Art der Verwertung außerhalb der Grenzen
                des Urheberrechtes bedürfen der schriftlichen Zustimmung des jeweiligen Autors bzw. Erstellers. Downloads und
                Kopien dieser Seite sind nur für den privaten, nicht kommerziellen Gebrauch gestattet. Soweit die Inhalte auf
                dieser Seite nicht vom Betreiber erstellt wurden, werden die Urheberrechte Dritter beachtet. Insbesondere
                werden Inhalte Dritter als solche gekennzeichnet. Sollten Sie trotzdem auf eine Urheberrechtsverletzung
                aufmerksam werden, bitten wir um einen entsprechenden Hinweis. Bei Bekanntwerden von Rechtsverletzungen werden
                wir derartige Inhalte umgehend entfernen.
            </p>
        </div>

        <div class="tab-pane fade" id="tab-datenschutz" role="tabpanel" aria-labelledby="tab-datenschutz-btn">
            <h3 class="h5 fw-bold text-primary mb-3">Datenschutzerklärung (DSGVO)</h3>

            <h4 class="h6 fw-semibold">1. Allgemeine Hinweise</h4>
            <p class="small">
                Die Betreiber dieser Seiten nehmen den Schutz Ihrer persönlichen Daten sehr ernst. Wir behandeln Ihre
                personenbezogenen Daten vertraulich und entsprechend den gesetzlichen Datenschutzvorschriften (insbesondere
                DSGVO und BDSG) sowie dieser Datenschutzerklärung. Verantwortliche Stelle ist die im Impressum genannte Person.
            </p>
            <p class="small">
                Wir weisen darauf hin, dass die Datenübertragung im Internet (z. B. bei der Kommunikation per E-Mail)
                Sicherheitslücken aufweisen kann. Für die eigene Sicherung jeglicher Weiterbildungsdaten ist jeder Nutzer
                selbst verantwortlich; für verloren gegangene Informationen wird keine Haftung übernommen.
            </p>

            <h4 class="h6 fw-semibold">2. Server-Log-Files (Art. 6 Abs. 1 lit. f DSGVO)</h4>
            <p class="small">
                Der Provider der Seiten erhebt und speichert automatisch Informationen in so genannten Server-Log-Files, die
                Ihr Browser automatisch übermittelt. Dies sind Browsertyp/Browserversion, verwendetes Betriebssystem,
                Referrer-URL, Hostname des zugreifenden Rechners sowie Uhrzeit der Serveranfrage. Diese Daten werden nicht
                mit anderen Datenquellen zusammengeführt.
            </p>

            <h4 class="h6 fw-semibold">3. Technisch notwendige Session-Cookies (Art. 6 Abs. 1 lit. f DSGVO / § 25 Abs. 2 TDDDG)</h4>
            <p class="small">
                Diese Webapplikation verwendet ausschließlich technisch notwendige Session-Cookies, um Ihren Login-Status
                sowie den gewählten Fachbereich während Ihrer Sitzung bereitzustellen und Formulare abzusichern (CSRF-Schutz).
                Es werden keine Tracking-Cookies, keine Analyse-Tools (wie Google Analytics) und keine Social-Media-Plugins
                automatisch geladen.
            </p>

            <h4 class="h6 fw-semibold">4. Registrierung und Weiterbildungsdaten (Art. 6 Abs. 1 lit. b / lit. a DSGVO)</h4>
            <p class="small">
                Bei der Nutzung der Online-Dokumentation werden die von Ihnen eingegebenen Daten (Name bzw. Kürzel,
                Ausbildungsbeginn, Rotationen, Fortbildungen und OP-Zahlen) in der Datenbank gespeichert, um Ihnen die
                elektronische Weiterbildungsübersicht bereitzustellen. Passwörter werden ausschließlich gehasht (bcrypt)
                abgelegt.
            </p>

            <h4 class="h6 fw-semibold">5. Externe Dienste (Google Maps per 2-Klick-Lösung)</h4>
            <p class="small">
                Auf der Kontaktseite ist eine Karte von Google Maps (Google Ireland Limited) erst nach ausdrücklicher
                Aktivierung durch Klick auf „Google Maps laden“ eingebunden (Art. 6 Abs. 1 lit. a DSGVO). Erst danach wird
                eine Verbindung zu Servern von Google aufgebaut.
            </p>

            <h4 class="h6 fw-semibold">6. Ihre Rechte</h4>
            <p class="small mb-0">
                Sie haben jederzeit das Recht auf Auskunft über Ihre gespeicherten personenbezogenen Daten, deren Herkunft und
                Empfänger und den Zweck der Datenverarbeitung sowie ein Recht auf Berichtigung, Löschung, Einschränkung der
                Verarbeitung, Datenübertragbarkeit und Widerspruch (Art. 15–21 DSGVO) sowie ein Beschwerderecht bei einer
                Datenschutz-Aufsichtsbehörde.
            </p>
        </div>

        <div class="tab-pane fade" id="tab-lizenzen" role="tabpanel" aria-labelledby="tab-lizenzen-btn">
            <h3 class="h5 fw-bold text-primary mb-3">Verwendete Lizenzen &amp; Bildnachweise</h3>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0">
                    <strong>OP-Hintergrundbild:</strong>
                    <a href="https://commons.wikimedia.org/wiki/File:Cardiac_operating_room.jpg" target="_blank" rel="noopener noreferrer">
                        Cardiac operating room
                    </a>
                    – Ruhrfisch / Wikimedia Commons (CC BY-SA 2.0)
                </li>
                <li class="list-group-item px-0">
                    <strong>Skalpell-Grafik / Logo:</strong>
                    <a href="https://pixabay.com/de/skalpell-hand-handschuhen-31123/" target="_blank" rel="noopener noreferrer">
                        Skalpell Hand Handschuhe
                    </a>
                    – Pixabay (CC0 1.0)
                </li>
                <li class="list-group-item px-0">
                    <strong>Frontend-Framework:</strong>
                    Bootstrap v5.3.3 – lokal eingebunden (MIT-Lizenz)
                </li>
            </ul>
        </div>
    </div>
    <?php
}

<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * German language strings for qtype_vimipad.
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowedshapes'] = 'Erlaubte Knotenformen';
$string['allowedshapes_help'] = 'Die Knotenformen, die die Lernenden verwenden dürfen. Wenn Sie keine Auswahl treffen, sind alle Formen des ausgewählten Diagrammtyps zulässig. Formen, die nicht zum ausgewählten Diagrammtyp gehören, können nicht ausgewählt werden.';
$string['answer'] = 'Deine Map';
$string['grading'] = 'Automatische Bewertung';
$string['invalidmap'] = 'Die eingereichte Map ist für diese Frage keine gültige ViMi-Pad-Map.';
$string['mapsettings'] = 'Map-Einstellungen';
$string['minnodes'] = 'Mindestanzahl Knoten';
$string['minnodes_help'] = 'Wird nur verwendet, wenn keine Musterlösung hinterlegt ist. Die Lernenden erhalten die Hälfte der Punkte, sobald ihre Map mindestens so viele Knoten enthaelt. Null bedeutet, dass diese Hälfte immer vergeben wird.';
$string['minrelations'] = 'Mindestanzahl Relationen';
$string['minrelations_help'] = 'Wird nur verwendet, wenn keine Musterlösung hinterlegt ist. Die Lernenden erhalten die Hälfte der Punkte, sobald ihre Map mindestens so viele Relationen enthaelt. Null bedeutet, dass diese Hälfte immer vergeben wird.';
$string['noscript'] = 'Diese Frage benötigt aktiviertes JavaScript, um die Map zu erstellen.';
$string['pleasedrawmap'] = 'Bitte erstelle deine Map, bevor du sie abgibst.';
$string['pluginname'] = 'ViMi Pad';
$string['pluginname_help'] = 'Eine ViMi-Pad-Frage fordert die Lernenden auf, eine visuelle Wissensmap (Concept Map, Mindmap, Baum und mehr) innerhalb eines gewählten Diagrammprofils zu erstellen. Die abgegebene Map wird automatisch gegen die Musterlösung der Autorin bzw. des Autors bewertet oder, wenn keine hinterlegt ist, gegen strukturelle Mindestanforderungen.';
$string['pluginname_link'] = 'question/type/vimipad';
$string['pluginnameadding'] = 'ViMi-Pad-Frage hinzufügen';
$string['pluginnameediting'] = 'ViMi-Pad-Frage bearbeiten';
$string['pluginnamesummary'] = 'Lässt Lernende eine visuelle Wissensmap als Antwort erstellen, eingeschränkt auf ein Diagrammprofil und automatisch bewertet. Basiert auf der ViMi-Pad-Aktivität (mod_vimipad).';
$string['privacy:metadata'] = 'Der Fragetyp ViMi Pad speichert selbst keine personenbezogenen Daten. Die Map der Lernenden wird von der Moodle-Frage-Engine als Versuchsantwort gespeichert.';
$string['profile'] = 'Diagrammprofil';
$string['profile_help'] = 'Das ViMi-Pad-Diagrammprofil, auf das die Map der Lernenden eingeschränkt wird, zum Beispiel Concept Map, Mindmap oder Baum. Die Liste stammt aus der ViMi-Pad-Aktivität.';
$string['referencemap'] = 'Musterlösung (Map)';
$string['referencemap_help'] = 'Lade eine Musterlösung als ViMi-Pad-Map im JSON-Export hoch. Wenn hinterlegt, wird die Map der Lernenden danach bewertet, wie viele der Referenzknoten und -relationen sie reproduziert. Leer lassen, um stattdessen gegen die Mindestanzahl an Knoten und Relationen zu bewerten.';
$string['referencemapincompatible'] = 'Die Musterlösung passt nicht zum gewählten Profil und den erlaubten Formen. Laden Sie eine passende Musterlösung hoch oder setzen Sie das Profil zurück.';
$string['referencemapinvalid'] = 'Die Musterlösung ist keine gültige ViMi-Pad-Map. Bitte laden Sie eine als JSON exportierte ViMi-Pad-Map hoch.';
$string['responsesummary'] = 'Map mit {$a->nodes} Knoten und {$a->relations} Relation(en)';
$string['shape:cloud'] = 'Systemgrenze';
$string['shape:cloudsink'] = 'Systemgrenze (Senke)';
$string['shape:delay'] = 'Verzögerung';
$string['shape:diamond'] = 'Entscheidung';
$string['shape:ellipse'] = 'Ellipse';
$string['shape:parallelogram'] = 'Eingabe / Ausgabe';
$string['shape:parameter'] = 'Parameter';
$string['shape:rect'] = 'Rechteck';
$string['shape:roundrect'] = 'Abgerundetes Rechteck';
$string['shape:stock'] = 'Bestand';
$string['shape:terminator'] = 'Start / Ende';
$string['shape:valve'] = 'Rate (Ventil)';
$string['shapesnotinprofile'] = 'Mindestens eine gewählte Form wird vom gewählten Diagrammprofil nicht unterstützt.';
$string['unknownprofile'] = 'Das gewählte Diagrammprofil gibt es auf dieser Website nicht.';

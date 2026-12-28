<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support\Demo;

use Capell\FoundationTheme\Support\Demo\SelfHostedDemoMedia;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;

/**
 * The guides of the invented campervan hire firm, each with its full text. Every person, place of business and number
 * in them is made up.
 *
 * @phpstan-type Guide array{surface: string, slug: string, part: string, title: string, summary: string, checked: string, checkedBy: string, picture: string, headings: array<string, string>, text: string}
 */
final class KnowledgeDemoGuides
{
    public const string BEFORE = 'Before you set off';

    public const string ON_THE_ROAD = 'On the road';

    public const string BRINGING_BACK = 'Bringing it back';

    public const string FIRST_SCREEN = 'first-screen';

    /** @return list<Guide> in the order in which a trip needs them */
    public static function all(): array
    {
        return [
            self::whatToBring(),
            self::secondDriver(),
            self::changeDates(),
            self::lightTheStove(),
            self::findAPitch(),
            self::waterTank(),
            self::textTheVan(),
            self::howCleanIsClean(),
            self::runningLate(),
            self::deposit(),
        ];
    }

    public static function url(string $surface): string
    {
        foreach (self::all() as $guide) {
            if ($guide['surface'] === $surface) {
                return '/' . $guide['slug'];
            }
        }

        return '/theme-knowledge-directory';
    }

    /** The picture of the sea front is the theme's first screen, so it is kept once. */
    public static function picture(string $group): ?string
    {
        return $group === self::FIRST_SCREEN
            ? SelfHostedDemoMedia::firstScreenUrl(KnowledgeThemeServiceProvider::THEME_KEY)
            : SelfHostedDemoMedia::poolUrl('roadside', $group, 1);
    }

    /** @return Guide */
    private static function whatToBring(): array
    {
        return self::guide('what-to-bring', self::BEFORE, 'What to bring, and what is in the van', 'The van has a kitchen, bedding for the berths you booked and a full gas bottle. You bring clothes, food and a torch.', '2026-11-04', 'Morag Reid, Oban depot', self::FIRST_SCREEN, ['in-the-van' => 'Already in the van', 'you-bring' => 'What you bring', 'leave-behind' => 'Better left at home'], <<<'HTML'
            <p>Every van leaves the depot packed the same way, so you can plan the boot before you see it.</p>
            <h2 id="in-the-van">Already in the van</h2>
            <ul>
                <li>Two pans, a kettle, a sharp knife, a chopping board, and plates and cutlery for each berth.</li>
                <li>A duvet, a pillow and clean sheets for every person on the booking.</li>
                <li>A full gas bottle, a mains lead, a hose and two levelling ramps.</li>
                <li>A first aid kit and a fire blanket, both on the hook beside the side door.</li>
            </ul>
            <h2 id="you-bring">What you bring</h2>
            <ul>
                <li>Towels. We stopped lending them because they never dried.</li>
                <li>A torch each, and slippers. The floor is cold at six in the morning.</li>
                <li>Your driving licence. We cannot hand over the keys without it.</li>
            </ul>
            <h2 id="leave-behind">Better left at home</h2>
            <p>Hard suitcases do not fit under the bed. Pack soft bags, which fold flat once they are empty.</p>
            HTML);
    }

    /** @return Guide */
    private static function secondDriver(): array
    {
        return self::guide('second-driver', self::BEFORE, 'Add a second driver', 'A second driver costs £15 for the whole trip. Tell us before you collect the van, and bring both licences.', '2026-10-21', 'Callum Ness, bookings', 'woods', ['who-can-drive' => 'Who can drive', 'how-to-add' => 'How to add someone'], <<<'HTML'
            <p>Long days are easier with two drivers. One extra name costs £15 for the whole trip, however long it is.</p>
            <h2 id="who-can-drive">Who can drive</h2>
            <p>Anyone from 25 to 74 who has held a full licence for two years. Six points or fewer is fine. If you are not sure, ring us and read out what the licence says.</p>
            <h2 id="how-to-add">How to add someone</h2>
            <ol>
                <li>Write to us with your booking number and the driver's full name and date of birth.</li>
                <li>We answer within a day and send a new hire agreement.</li>
                <li>Both drivers bring their licences to the depot. We keep a copy and hand them straight back.</li>
            </ol>
            <p>You can also add a driver at the desk. Allow twenty more minutes for the insurance to go through.</p>
            HTML);
    }

    /** @return Guide */
    private static function changeDates(): array
    {
        return self::guide('change-dates', self::BEFORE, 'Change or cancel your dates', 'Moving your dates is free until 14 days before you collect the van. After that it depends on whether someone else can take it.', '2026-11-12', 'Callum Ness, bookings', 'dawn', ['moving' => 'Moving your dates', 'cancelling' => 'Cancelling'], <<<'HTML'
            <p>Have your booking number ready. It is at the top of the email we sent when you booked.</p>
            <h2 id="moving">Moving your dates</h2>
            <p>Until 14 days before you collect the van, you can move your trip for nothing. You pay the difference only if the new dates fall in a dearer season. Closer than that, we move you if the van is free.</p>
            <h2 id="cancelling">Cancelling</h2>
            <table>
                <thead><tr><th scope="col">When you tell us</th><th scope="col">What you get back</th></tr></thead>
                <tbody>
                    <tr><td>More than 28 days before</td><td>Everything</td></tr>
                    <tr><td>14 to 28 days before</td><td>Half</td></tr>
                    <tr><td>Less than 14 days before</td><td>Half, if someone else takes the van</td></tr>
                </tbody>
            </table>
            <p>The money goes back to the card you paid with and takes up to five working days.</p>
            HTML);
    }

    /** @return Guide */
    private static function lightTheStove(): array
    {
        return self::guide('light-the-stove', self::ON_THE_ROAD, 'Light the stove', 'Open the roof vent, turn the red tap under the sink, then hold the knob in for ten seconds after the flame catches.', '2026-11-18', 'Morag Reid, Oban depot', 'pan', ['steps' => 'Step by step', 'will-not-light' => 'If it will not light', 'smell-gas' => 'If you smell gas'], <<<'HTML'
            <p>The stove runs on gas from the bottle in the left-hand locker. It works with the engine off and the doors open.</p>
            <h2 id="steps">Step by step</h2>
            <ol>
                <li>Open the roof vent. A flame uses up the air in a small van.</li>
                <li>Turn the red tap under the sink so that it points along the pipe.</li>
                <li>Press the knob in, turn it to the large flame and click the lighter.</li>
                <li>Keep the knob pressed for ten seconds after the flame catches, then let go.</li>
            </ol>
            <h2 id="will-not-light">If it will not light</h2>
            <p>Air gets into the pipe when a bottle is new. Hold the knob in for half a minute and try again. If the second ring lights and the first does not, wipe the burner dry.</p>
            <h2 id="smell-gas">If you smell gas</h2>
            <p>Turn the red tap off, open every door and get out. Do not touch a switch. Ring us on <a href="tel:01632960733">01632 960 733</a> from outside the van.</p>
            HTML);
    }

    /** @return Guide */
    private static function findAPitch(): array
    {
        return self::guide('find-a-pitch', self::ON_THE_ROAD, 'Find a pitch tonight', 'Ring a site before four, ask for a hard pitch when it has rained, and have a second place in mind.', '2026-09-30', 'Ishbel Grant, Penrith depot', 'night', ['before-four' => 'Ring before four', 'no-site' => 'When every site is full'], <<<'HTML'
            <p>Most sites keep a few places for people who ring on the day. They go in the afternoon.</p>
            <h2 id="before-four">Ring before four</h2>
            <p>Say that you have a van of 5.4 metres and need a mains hook-up. After rain, ask for a hard pitch. A two-tonne van sinks into wet grass, and pulling one out costs more than the night did.</p>
            <h2 id="no-site">When every site is full</h2>
            <ul>
                <li>Ask the site you ring who else is nearby. They always know.</li>
                <li>Many pubs let you stay in the car park if you eat there. Ask first.</li>
                <li>Do not stop in a passing place or in front of a gate, even for an hour.</li>
            </ul>
            <p>Each van has a printed map in the door pocket with the 60 sites our customers go back to.</p>
            HTML);
    }

    /** @return Guide */
    private static function waterTank(): array
    {
        return self::guide('empty-the-water-tank', self::ON_THE_ROAD, 'Empty the water tank', 'Waste water goes down a drain marked for it, never onto grass. The tap is under the van, behind the back wheel.', '2026-10-08', 'Ishbel Grant, Penrith depot', self::FIRST_SCREEN, ['where' => 'Where to empty it', 'how' => 'How to empty it'], <<<'HTML'
            <p>The van has two tanks: one for clean water, and one for what goes down the sink. The second fills in about two days.</p>
            <h2 id="where">Where to empty it</h2>
            <p>Every site has a drain for waste water, often beside the taps. Soapy water kills what lives in a stream, so never let it run onto the ground.</p>
            <h2 id="how">How to empty it</h2>
            <ol>
                <li>Park with the back wheel beside the drain.</li>
                <li>Put the grey hose from the locker on the pipe behind the wheel.</li>
                <li>Turn the lever down and wait three minutes.</li>
                <li>Turn it back up before you drive away. The light on the panel goes out.</li>
            </ol>
            HTML);
    }

    /** @return Guide */
    private static function textTheVan(): array
    {
        $figure = sprintf(
            '<figure><img src="%s" alt="A blue campervan with a raised roof parked beside the sea" width="1600" height="1067"><figcaption>Mabel, one of the nineteen vans that answer a text message.</figcaption></figure>',
            e((string) self::picture(self::FIRST_SCREEN)),
        );

        return self::guide('detail', self::ON_THE_ROAD, 'Ask the van by text message', 'Send one word to the van and it answers with its battery, water, gas or place. It works on any phone, without an app.', '2026-12-02', 'Morag Reid, Oban depot', 'night', ['first-message' => 'Send your first message', 'reading-an-answer' => 'Reading an answer', 'warnings' => 'Let the van warn you', 'no-answer' => 'When no answer comes', 'words-and-answers' => 'Every word the van knows'], <<<HTML
            <p>Every van has a small box behind the driver's seat that measures its battery, water and gas. You can ask it a question from bed, from the beach or from a pub two miles away.</p>
            <h2 id="first-message">Send your first message</h2>
            <p>The van's own number is on the key ring. Save it under the van's name, then send the word <code>BATTERY</code>. Capital letters do not matter.</p>
            <pre><code>You:   BATTERY
            Mabel: Battery 78%. Heater on low until 07:00 uses 22%.</code></pre>
            <p>An answer takes about ten seconds. Your phone company charges one ordinary message for each question, and the van's answers cost you nothing.</p>
            {$figure}
            <h2 id="reading-an-answer">Reading an answer</h2>
            <p>The first number is what is left. The second part tells you what that means for tonight. Three answers deserve some care:</p>
            <ul>
                <li><strong>Battery below 40%.</strong> Drive for an hour, or plug the van in. The fridge switches itself off at 25%.</li>
                <li><strong>Waste water above 80%.</strong> The sink will drain slowly. <a href="/theme-knowledge-empty-the-water-tank">Empty the tank</a> before you cook.</li>
                <li><strong>Gas below 15%.</strong> That is about six kettles. Any depot swaps the bottle without charge.</li>
            </ul>
            <h2 id="warnings">Let the van warn you</h2>
            <p>You can ask for a message before something runs out. Send the word <code>WARN</code>, what to watch, and the number to watch for.</p>
            <pre><code>You:   WARN WATER 20
            Mabel: I will text you when clean water reaches 20%.

            You:   WARN OFF
            Mabel: All warnings are off.</code></pre>
            <p>A warning comes once. The van sends it again only after the tank has been filled or the battery charged.</p>
            <blockquote><p>The van is a good guest. It speaks when it is asked, and when the lights are about to go out.</p></blockquote>
            <h2 id="no-answer">When no answer comes</h2>
            <ol>
                <li>Look at your own phone first. The van needs a signal, and so do you.</li>
                <li>Turn the key one click and wait a minute. The box sleeps when the battery is very low.</li>
                <li>Press the green button on the box until the light blinks twice, then send <code>HELLO</code>.</li>
            </ol>
            <p>Still nothing? The panel above the side door shows the same numbers. Ring us on <a href="tel:01632960733">01632 960 733</a> and we will look at the box from here.</p>
            HTML);
    }

    /** @return Guide */
    private static function howCleanIsClean(): array
    {
        return self::guide('how-clean-is-clean', self::BRINGING_BACK, 'How clean is clean', 'Sweep the floor, wash up and empty both tanks. We do the windows, the bedding and the outside.', '2026-10-15', 'Ishbel Grant, Penrith depot', 'woods', ['you-do' => 'What you do', 'we-do' => 'What we do'], <<<'HTML'
            <p>Half an hour is enough. Nobody checks the corners with a white glove.</p>
            <h2 id="you-do">What you do</h2>
            <ul>
                <li>Sweep the floor, and shake the mats outside.</li>
                <li>Wash up, and leave the pans dry in the drawer.</li>
                <li>Empty the waste water and the toilet.</li>
                <li>Take your rubbish with you, or use the bins at the depot.</li>
            </ul>
            <h2 id="we-do">What we do</h2>
            <p>We wash the bedding, the windows and the outside after every trip. Sand is part of the job. A van that smells of smoke or wet dog takes us a day, and we charge £60 for that.</p>
            HTML);
    }

    /** @return Guide */
    private static function runningLate(): array
    {
        return self::guide('running-late', self::BRINGING_BACK, 'If you are running late', 'Ring us as soon as you know. The first hour is free, and after that we charge £20 an hour.', '2026-11-25', 'Callum Ness, bookings', 'dawn', ['ring-us' => 'Ring us first', 'after-six' => 'After six in the evening'], <<<'HTML'
            <p>Ferries stop, and sheep stand in the road. Tell us early and we can nearly always help.</p>
            <h2 id="ring-us">Ring us first</h2>
            <p>Call <a href="tel:01632960733">01632 960 733</a> as soon as you know. The first hour costs nothing. After that it is £20 an hour, because someone stays behind to let you in.</p>
            <h2 id="after-six">After six in the evening</h2>
            <p>The gate closes at six. Park on the road in front of it, lock the van and put the keys in the blue box beside the door. Your trip ends when the keys drop, and we check the van in the morning.</p>
            HTML);
    }

    /** @return Guide */
    private static function deposit(): array
    {
        return self::guide('deposit', self::BRINGING_BACK, 'Get your deposit back', 'We release the £500 on the day you bring the van back. Your bank needs up to five working days to show it.', '2026-11-28', 'Callum Ness, bookings', 'pan', ['when' => 'When it comes back', 'when-we-keep-some' => 'When we keep some of it'], <<<'HTML'
            <p>We never take the £500. Your bank sets it aside while you have the van, and lets it go when we say so.</p>
            <h2 id="when">When it comes back</h2>
            <p>We walk round the van with you and release the money the same day. Banks take between one and five working days to show it.</p>
            <h2 id="when-we-keep-some">When we keep some of it</h2>
            <ul>
                <li>Damage that was not there when you left. We send photographs and the bill from the garage.</li>
                <li>Fuel, if the tank is less full than when you collected the van.</li>
                <li>Tolls and parking fines that reach us later.</li>
            </ul>
            <p>You hear from us before anything is taken. If you do not agree, write back and a second person looks at it.</p>
            HTML);
    }

    /**
     * @param  array<string, string>  $headings
     * @return Guide
     */
    private static function guide(string $surface, string $part, string $title, string $summary, string $checked, string $checkedBy, string $picture, array $headings, string $text): array
    {
        return [
            'surface' => $surface,
            'slug' => 'theme-knowledge-' . $surface,
            'part' => $part,
            'title' => $title,
            'summary' => $summary,
            'checked' => $checked,
            'checkedBy' => $checkedBy,
            'picture' => $picture,
            'headings' => $headings,
            'text' => trim($text),
        ];
    }
}

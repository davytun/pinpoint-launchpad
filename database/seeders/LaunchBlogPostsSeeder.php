<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use Illuminate\Database\Seeder;

class LaunchBlogPostsSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'title' => 'Introducing Pinpoint: The Email That Arrived Eleven Weeks Too Late',
                'slug' => 'introducing-pinpoint-eleven-weeks-too-late',
                'excerpt' => 'A great company, a missing signature and a lost round. Why we built Pinpoint to help startups and SMEs prove they are ready for investment, before diligence begins.',
                'author_name' => 'The Pinpoint Team',
                'category' => 'Founders',
                'is_published' => true,
                'published_at' => now()->subDay(),
                'body' => <<<'HTML'
<p><em>A story about a great company, a missing signature, and why we built Pinpoint.</em></p>

<p>Ama had rehearsed the pitch so many times she could hear it in her sleep.</p>

<p>Three years of building. A logistics platform that moved goods for more than two hundred businesses. Revenue growing every quarter. A team of fourteen who believed in her enough to take salaries below what they could earn elsewhere.</p>

<p>The meeting went better than she had dared to hope. The investor leaned forward at the right moments. He asked sharp questions about unit economics, and she had sharp answers. When it ended, he shook her hand and said the words every founder waits for: “Let’s move to diligence.”</p>

<p>She walked out into the afternoon heat and called her co-founder from the car park. “I think this is it.”</p>

<p>She was right about the company. She was wrong about what came next.</p>

<p>Ama isn’t one founder. She is a composite of dozens we have worked with, in Lagos and Nairobi, London and beyond. Her details change from city to city. Her story rarely does.</p>

<h2>The checklist</h2>

<p>The diligence request arrived two days later. Forty-three items. Most were easy. But three were not.</p>

<p><strong>“Please confirm the company owns all intellectual property in the platform.”</strong> The first version of Ama’s software had been written by a talented freelance developer. He was paid on time and they parted as friends. Nobody had ever asked him to sign an IP assignment. Legally, part of the code at the heart of her company might still be his.</p>

<p><strong>“Please provide a fully diluted cap table reconciled to statutory filings.”</strong> In the early days, Ama had promised a friend 5% of the company for help with the first customers. The promise was made over a message thread. It was never documented and never filed. Was he a shareholder or not? Nobody could say for certain.</p>

<p><strong>“Please confirm all licences required to operate in each market.”</strong> When the company expanded into a second country, it had started trading before its local registration was complete. The registration came through eventually. The gap in between was still there.</p>

<p>None of these problems was fatal. Each one could be fixed. But fixing them took time: tracking down the developer, agreeing terms with the friend, getting lawyers in two countries to confirm the position, and filing the right documents.</p>

<p><strong>Eleven weeks.</strong></p>

<p>On the morning the last document was signed, Ama opened her inbox to a message from the investor.</p>

<blockquote><p>“We still love what you’ve built. But our fund has committed its allocation for this cycle. Let’s stay in touch.”</p></blockquote>

<p>The company hadn’t changed. The opportunity had.</p>

<h2>The pattern</h2>

<p>We are lawyers. For years, our work has put us in rooms like the one Ama walked out of: helping founders get ready, and helping investors decide.</p>

<p>From the founder’s side of the table, we watched the same scene play out again and again. Strong businesses, real customers, capable teams, losing momentum not because of what they had built, but because of what they couldn’t prove quickly enough.</p>

<p>From the investor’s side, we heard the mirror image. Investors want to back great companies, especially in fast-growing markets. But every new deal means establishing the same basics from scratch. Who owns what? Is the company allowed to do what it does? Do the records match the story? When those answers take months, good companies get passed over, not because they lack merit, but because uncertainty is expensive.</p>

<p>Both sides wanted the same thing. What was missing between them was trust, established early, on evidence.</p>

<p>So we asked a simple question: what if Ama had known on day one what the investor would find on day sixty?</p>

<p>Pinpoint is our answer.</p>

<h2>Ama’s second chance</h2>

<p>Let’s rewind Ama’s story by six months, and give her Pinpoint.</p>

<p>It starts with ten minutes and a free Self-Scan. One quiet evening, Ama answers a set of focused questions about her company. Before she closes her laptop, she has a readiness score and three highlighted gaps: intellectual property ownership, an undocumented equity promise, and a licensing timeline in her second market. The same three that would have cost her the round. Now they are just a to-do list.</p>

<p>Next comes the Pinpoint Investment Assessment. Ama uploads her documents to a secure portal. Our team, working with qualified lawyers in each market she operates in, reviews what an investor will review: her incorporation, ownership, IP, licences, key contracts, and governance. Within weeks, she has clear findings and a practical plan, in plain language, with each gap ranked by how much it matters to an investor.</p>

<p>Then she closes the gaps on her own timeline. She contacts the developer while they are still on good terms and he signs an assignment. She formalises her friend’s stake properly. She documents the licensing position. There’s no investor waiting and no clock running, so there’s no panic.</p>

<p>Finally, she earns her Verified Profile. It is a clear record of what was checked and what was confirmed, with an issue date and a validity period. When the investor leans forward this time and says “let’s move to diligence,” Ama shares her profile.</p>

<p>The conversation that follows is about her vision, her traction and her team. The basics are already done.</p>

<p>That is the whole idea: move the hard questions to the beginning, when they are cheap to answer, instead of the end, when they can cost you everything.</p>

<h2>It isn’t only Ama’s story</h2>

<p><strong>The founder abroad.</strong> Think of a fintech founder in Delaware preparing to raise from investors in Dubai and Lagos, or a healthtech team in Nairobi expanding into new markets. Different laws, the same questions. Leveraging key partnerships, Pinpoint works with the relevant laws and regulations in the markets our clients operate in, so the review fits the rules where the business actually trades.</p>

<p><strong>The investor.</strong> Think of an angel syndicate reviewing thirty companies a quarter, or a fund that would like to look beyond its home market but can’t afford weeks of basic diligence on every lead. A Verified Profile gives them a consistent, evidence-based starting point, shared with the founder’s consent, so their time goes on judgement rather than paperwork.</p>

<p>Different people, the same gap. Pinpoint closes it.</p>

<h2>What we promise, and what we don’t</h2>

<p>We don’t promise funding. No one honestly can. We don’t take a share of what you raise, and we aren’t a crowdfunding platform. You pay a fixed fee for work we complete, and you decide who sees your profile.</p>

<p>What we do promise is that you will know exactly where you stand, what an investor is likely to find, and how to fix it, before it matters. And when you are ready, you will be able to prove it.</p>

<p>Great companies rarely fail to raise for lack of potential. Too often, they fail because the proof arrives too late.</p>

<p>Let’s make sure yours arrives on time.</p>

<p><a href="/diagnostic"><strong>Take the free Self-Scan.</strong></a> It takes about ten minutes, and you’ll know where you stand.</p>

<p>Investing in early-stage companies or SMEs? Ask us about verified deal flow at <a href="mailto:pinpoint@infusionlawyers.com">pinpoint@infusionlawyers.com</a>.</p>

<p><em>— The Pinpoint Team</em></p>
HTML,
            ],
            [
                'title' => 'Pinpoint for Investors: The Two Deals That Taught Lena to Start at the End',
                'slug' => 'pinpoint-for-investors-start-at-the-end',
                'excerpt' => 'One deal died in week nine of diligence. Another was never pursued because diligence cost too much. How Pinpoint’s Verified Profiles help investors see startups clearly from the first look.',
                'author_name' => 'The Pinpoint Team',
                'category' => 'Investors',
                'is_published' => true,
                'published_at' => now(),
                'body' => <<<'HTML'
<p><em>One deal she lost by saying yes. One she lost by saying no. And what both of them taught us about where diligence should begin.</em></p>

<p>Lena has a rule: never fall in love in the first meeting.</p>

<p>But she breaks it about twice a year.</p>

<p>The first time this year was a Tuesday. A founding team of three had built software that helped small retailers manage their inventory and get paid faster. The demo was clean. The customers were real, more than four hundred of them across two countries, and many of them paying every month. The founders talked about their market the way the best founders do: precisely, without hype, as though they had already lived in the future they were describing.</p>

<p>By the end of the hour, Lena had stopped taking notes and started picturing the board seat.</p>

<p>She went back to her partners that afternoon. “I think we’ve found the startup we have been looking for.”</p>

<p>Lena isn’t one investor. She is a composite of the angels, fund partners, and syndicate leads out there, whether in Lagos or London, New York or Nairobi. While her portfolio changes from person to person, her two stories rarely do.</p>

<h2>Deal one: the “yes” that died in week nine</h2>

<p>The term sheet went out within a fortnight. Then came the part nobody puts in the pitch deck.</p>

<p>Lena’s team sent the diligence list. Her lawyers opened the data room. Weeks passed, as they always do, in a steady drip of follow-up questions and promised documents.</p>

<p>In week five, they found that the company’s second market had been running for a year on an expired operating registration. It was fixable, the founders said, and the paperwork was in progress.</p>

<p>In week seven, they found that one of the three founders held his shares through a personal holding company with an unresolved dispute between its own shareholders. That was fixable too, but slower.</p>

<p>In week nine, the real problem surfaced. The payments feature that the customers loved most was built on a licence from a third-party provider. The licence couldn’t be transferred, and it could be cancelled on a change of control. In other words, the very investment Lena was about to make could switch off the product’s best feature.</p>

<p>The founders hadn’t hidden any of this. They simply hadn’t known it mattered.</p>

<p>Lena’s partners met on a Friday. The legal fees were already significant. The team had spent the better part of a quarter on one company. The risk had become impossible to price.</p>

<p>They walked away.</p>

<p>Nobody was at fault, and yet everybody lost: the founders, who were good; Lena’s fund, which had sunk time and money into a dead deal; and the four hundred customers, who never got the faster growth the investment would have paid for.</p>

<h2>Deal two: the “no” that cost more</h2>

<p>The second story is quieter, and in some ways it hurts more.</p>

<p>A few months later, a modest-looking startup crossed Lena’s desk: a two-year-old agritech company whose software connected smallholder farmers directly with food processors, growing steadily in a market Lena didn’t know well. It was interesting, but foreign to her. The cheque would be small, and the diligence would mean new lawyers, a new jurisdiction, and unfamiliar rules.</p>

<p>She ran the numbers in her head. Weeks of work and a legal bill that would eat a real share of the cheque, for a company she couldn’t yet tell apart from a dozen others like it.</p>

<p>She passed. It was a reasonable decision, and most investors would have made the same one.</p>

<p>Eighteen months later, she read about the company’s next round, led by an investor who had taken the time she couldn’t.</p>

<p>Deal one cost Lena a quarter. Deal two cost her a company. Both had the same root cause: in early-stage investing, the basic facts arrive too slowly and cost too much to establish.</p>

<h2>What investors kept telling us</h2>

<p>We are lawyers. We have spent years on both sides of the table, helping founders get ready and helping investors decide. When we asked investors what slowed them down, the answers were remarkably consistent—illustrative composites of what we hear, not quotes from any one investor:</p>

<blockquote><p>“I don’t mind paying for diligence on a company I’m serious about. I mind paying for it on companies I would have dropped in week one if I’d known.”</p></blockquote>

<blockquote><p>“Every deal starts from zero. Who owns the company? Who owns the IP? Are they licensed? It’s the same questions every time, answered in a different format every time.”</p></blockquote>

<blockquote><p>“I’d look at more companies outside my home market if I could trust the basics without flying in a law firm.”</p></blockquote>

<p>None of these investors wanted someone to make their decisions for them. They wanted the basic facts, established early, by someone with no stake in the outcome, so that their own judgement could start where it adds the most value.</p>

<p>That is what Pinpoint is built to do.</p>

<h2>Lena’s next quarter</h2>

<p>Let’s give Lena one more quarter, this time with Pinpoint.</p>

<p><strong>Monday: a sharper pipeline.</strong> Lena’s weekly deal digest arrives, filtered to her sectors, stages and cheque sizes. Each company in it has a Verified Profile showing its assessment tier, what was checked, what was confirmed and what is still open, all in the same format. In twenty minutes she can tell which companies have their foundations in order, and which ones she would have spent nine weeks discovering weren’t ready.</p>

<p><strong>Wednesday: the retail software company again.</strong> Imagine the same team from deal one, but this time their profile is already there. It shows the expired registration flagged and resolved. It shows the founder’s holding company issue flagged as open. And it shows the payments licence marked as a material gap, with its change-of-control risk spelled out in plain language. Lena reads it before the first meeting, not in week nine. Her first question to the founders is the right one. Either they have a credible plan, or she has saved her fund a quarter.</p>

<p><strong>Friday: the company she would have passed on.</strong> A business in an unfamiliar market catches her eye, but she still doesn’t know enough to commit to full diligence. So she commissions a Pinpoint Assessment for a fixed fee, with the founders’ agreement, carried out by our team and qualified local lawyers. Within weeks, she knows whether the basics stand up. If they do, her own diligence starts from solid ground. If they don’t, she has paid a fraction of what a full process would have cost to find out.</p>

<p>Neither scenario guarantees a good investment. Lena still has to judge the team, the market, and the price. But her judgment now starts where it matters most, and none of it goes on facts she could have had on day one.</p>

<h2>What Pinpoint is, and what it isn’t</h2>

<p>Investors are right to be sceptical of anything that claims to make diligence easier, so here is exactly what you get.</p>

<p><strong>We are independent.</strong> Every assessment follows the same methodology, whoever pays for it: the founder, a sponsor or an investor. We charge fixed fees for work we complete. We take no share of any deal, receive nothing when a company raises, and do not invest in companies we assess. The only thing we have to sell is the credibility of the assessment.</p>

<p><strong>We show our work.</strong> A Verified Profile records the scope of the review, the findings for each area, any open matters, and its issue and expiry dates. It also tells you what was not covered.</p>

<p><strong>Founders stay in control.</strong> You see a company’s profile only when the founders choose to share it with you. That consent is what makes founders willing to be assessed in the first place.</p>

<p><strong>We are not your decision-maker.</strong> A Verified Profile is not a recommendation, a valuation or a rating of investment merit. It establishes the basic facts so that your own diligence and judgement start further along. Where you need to rely formally on an Assessment Report, we can issue a Reliance Letter on agreed terms.</p>

<p><strong>We are not a broker or a crowdfunding platform.</strong> We do not arrange transactions or handle investment funds. Any deal is between you and the company.</p>

<h2>Start at the end</h2>

<p>Lena’s two deals taught her something every experienced investor eventually learns: the most expensive answers in early-stage investing are often the ones you get last.</p>

<p>Pinpoint moves them to the front. The questions that used to surface in week nine now come with the first look. Companies that aren’t ready get filtered out early, and companies that are ready can be backed with confidence, wherever they are.</p>

<p>The great companies are already being built, in your home market and in the ones you haven’t had time to explore. We would like to help you see them clearly.</p>

<p><a href="/investor"><strong>Join Pinpoint as an investor.</strong></a> Basic access is free. Browse Verified Profiles that founders have chosen to share, and request access to the companies that interest you.</p>

<p>Run a fund or syndicate? Ask us about Premium Access and Investor-commissioned Assessments at <a href="mailto:pinpoint@infusionlawyers.com">pinpoint@infusionlawyers.com</a>.</p>

<p><em>— The Pinpoint Team</em></p>
HTML,
            ],
        ];

        foreach ($posts as $post) {
            BlogPost::updateOrCreate(['slug' => $post['slug']], $post);
            $this->command?->info("Seeded blog post: {$post['slug']}");
        }
    }
}

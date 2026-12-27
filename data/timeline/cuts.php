<?php
/**
 * WHAT IF? — short play text for Chapter I and Eras I and IV.
 *
 * The original, full beats stay in archive_beats (added by the timeline pack
 * builder); notes, deeper notes and sources are never touched. This file only
 * supplies the short story shown on the play screen, a 4–6 word picture
 * caption, and choice labels of 8 words or fewer.
 *
 * Choice keys are the real timeline choice ids (legacy Chapter I choices are
 * scene-scoped, e.g. alex-48.open). Omitted 'result' means the UI falls back
 * to the original echo, which is already 18 words or fewer for every choice.
 */
declare(strict_types=1);

return [
    'scenes' => [
        /* ================= Chapter I (legacy bridge) ================= */
        'alex-48' => [
            'caption' => 'Silver coin of Cleopatra VII',
            'beats' => [
                ['t' => 'Caesar’s fleet burns in the Great Harbour.'],
                ['t' => 'The wind turns east; embers fall one street from the Library’s gates.'],
                ['t' => 'The walls will hold an hour or two, and ships sail in twenty minutes.'],
            ],
            'choices' => [
                'alex-48.open' => ['label' => 'Open the gates'],
                'alex-48.seal' => ['label' => 'Seal the doors'],
            ],
        ],
        'alex-415' => [
            'caption' => 'Painting of Hypatia, 1885',
            'beats' => [
                ['t' => 'Hypatia teaches mathematics and astronomy beneath the Library’s colonnade.'],
                ['t' => 'Students come from every shore to hear her.'],
                ['t' => 'Today an angry crowd gathers at the harbour gate, looking for her, and she has minutes.'],
            ],
            'choices' => [
                'alex-415.guard' => ['label' => 'Send the students to guard her'],
                'alex-415.harbour' => ['label' => 'Move her to the harbour in secret'],
            ],
        ],
        'alex-642' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'A treaty was signed in November 641, and the Byzantine fleet is leaving.'],
                ['t' => 'Amr ibn al-As waits outside the walls; his army is curious about the Greek books.'],
                ['t' => 'A messenger asks what is inside and why it should be kept, while the scribes wait.'],
            ],
            'choices' => [
                'alex-642.trade' => ['label' => 'Offer a trade: copies for the keys'],
                'alex-642.hide' => ['label' => 'Hide the archive beneath the city'],
            ],
        ],
        'alex-1486' => [
            'caption' => 'A printing press in Paris',
            'beats' => [
                ['t' => 'In Venice, Erhard Ratdolt’s press prints Euclid with movable type; his edition came out in 1482.'],
                ['t' => 'Your scholars hold a manuscript of Hero of Alexandria: steam engines, gears, automatic doors.'],
                ['t' => 'One letter could put these ideas in a thousand hands by winter, or the city could build in secret.'],
            ],
            'choices' => [
                'alex-1486.spread' => ['label' => 'Send the diagrams to the press'],
                'alex-1486.keep' => ['label' => 'Keep them for the city'],
            ],
        ],

        /* ================= Era I — The Ancient World ================= */
        'e1-aftermath' => [
            'caption' => 'The Great Library of Alexandria',
            'beats' => [
                ['t' => 'The fire is out, smoke sits in the colonnades, and the outer wing is open to the sky.'],
                ['t' => 'A clerk marks each case as saved, wet or gone.'],
                ['t' => 'The city is short of money, and the prefect, priests and harbour masters all want what is left.'],
            ],
            'choices' => [
                'e1-aftermath.reading' => ['label' => 'Rebuild a public reading room first'],
                'e1-aftermath.catalogued' => ['label' => 'Catalogue every surviving scroll first'],
                'e1-aftermath.harbour' => ['label' => 'Take the harbour dues for the fleet'],
            ],
        ],
        'e1-quay' => [
            'caption' => 'Greek Psalms on torn papyrus',
            'beats' => [
                ['t' => 'The harbour manifest lists sixty crates, but only forty are on the quay.'],
                ['t' => 'A dock boy saw a night boat leave with sealed cargo and a clerk’s pass.'],
                ['t' => 'The crates still here carry the Library’s mark and have not been opened since the fire.'],
            ],
            'choices' => [
                'e1-quay.open' => ['label' => 'Open the remaining crates now'],
                'e1-quay.sealed' => ['label' => 'Leave them sealed and log the manifest'],
            ],
        ],
        'e1-harbour-works' => [
            'caption' => 'The Pharos lighthouse, 1572',
            'beats' => [
                ['t' => 'Harbour dues have rebuilt the landing below the Pharos with new stone and mooring rings.'],
                ['t' => 'The harbour office needs scribes who write clearly and add up quickly, and asks the school.'],
                ['t' => 'A teacher sees a chance the Library did not plan for.'],
            ],
            'choices' => [
                'e1-harbour-works.scribes' => ['label' => 'Lend the harbour office three scribes'],
                'e1-harbour-works.engines' => ['label' => 'Offer a machine that lifts water'],
            ],
        ],
        'e1-prefect' => [
            'caption' => 'Silver coin of Cleopatra VII',
            'beats' => [
                ['t' => 'The last queen is dead; Rome now rules Egypt through a prefect.'],
                ['t' => 'The prefect offers to protect the Mouseion and pay its teachers if they swear loyalty to Rome.'],
                ['t' => 'Under the colonnade, some teachers want the money and some want to be left alone.'],
            ],
            'choices' => [
                'e1-prefect.patronage' => ['label' => 'Accept Roman patronage'],
                'e1-prefect.independent' => ['label' => 'Keep the school independent'],
                'e1-prefect.annexed' => ['label' => 'Move the school into the palace quarter'],
            ],
        ],
        'e1-rival-school' => [
            'caption' => 'Raphael’s School of Athens',
            'beats' => [
                ['t' => 'The rival school rents two halls and teaches the same subjects as the Mouseion.'],
                ['t' => 'Students walk from one lecture to the other in the same afternoon, comparing the teachers.'],
                ['t' => 'A message offers to merge back, or the rivals will take the next fee-paying class.'],
            ],
            'choices' => [
                'e1-rival-school.pay' => ['label' => 'Pay the rivals from the school chest'],
                'e1-rival-school.merge' => ['label' => 'Invite the rivals back into one school'],
            ],
        ],
        'e1-instruments' => [
            'caption' => 'Diagram of Hero’s aeolipile',
            'beats' => [
                ['t' => 'Hero of Alexandria draws a closed pot that spins when steam leaves it.'],
                ['t' => 'His students copy the drawing at two tables while a guild master watches from the door.'],
                ['t' => 'The guild master wants the drawing for his workshop.'],
            ],
            'choices' => [
                'e1-instruments.copy' => ['label' => 'Copy the drawing for every school'],
                'e1-instruments.build' => ['label' => 'Build the device with Hero’s students'],
                'e1-instruments.sell' => ['label' => 'Sell the drawing to the guild'],
            ],
        ],
        'e1-market' => [
            'caption' => 'Imagined harbour by Claude Lorrain',
            'beats' => [
                ['t' => 'Stalls near the harbour sell cheap scroll copies, some good and some careless.'],
                ['t' => 'A buyer asks where a text came from, and the stall keeper points to the Library.'],
                ['t' => 'The scribes want a rule: anyone may copy, but every copy must be checked against the original.'],
            ],
            'choices' => [
                'e1-market.open' => ['label' => 'Open copying to all who bring parchment'],
                'e1-market.guild' => ['label' => 'Let the scribes’ guild run the market'],
            ],
        ],
        'e1-heir' => [
            'caption' => 'Plan of a quiet house',
            'beats' => [
                ['t' => 'A teacher dies without a will, leaving four hundred scrolls and a room of instruments.'],
                ['t' => 'His heir, a young woman who studied with him, must decide today what happens to the house.'],
                ['t' => 'The city offers to buy it; the school’s teachers offer to run it together.'],
            ],
            'choices' => [
                'e1-heir.college' => ['label' => 'Leave the house to a teachers’ college'],
                'e1-heir.city' => ['label' => 'Leave the house to the city'],
            ],
        ],
        'e1-plague' => [
            'caption' => 'Thomas Cole’s imagined ruined city',
            'beats' => [
                ['t' => 'Ships bring a fever to the harbour; funeral processions fill the city and the markets fall quiet.'],
                ['t' => 'The school must decide how to face it, with few scribes and frightened readers.'],
                ['t' => 'A note at the door lists the readers who did not come back this week.'],
            ],
            'choices' => [
                'e1-plague.close' => ['label' => 'Close the school until the fever passes'],
                'e1-plague.hospital' => ['label' => 'Open the school as a fever hospital'],
                'e1-plague.copy' => ['label' => 'Keep the scribes copying behind closed doors'],
            ],
        ],
        'e1-fire270' => [
            'caption' => 'Thomas Cole’s imagined ruined city',
            'beats' => [
                ['t' => 'Fighting between Rome and Palmyra reaches Alexandria and breaks the royal quarter.'],
                ['t' => 'The Library stands amid the damage; one wall leans and the shelves behind it are still full.'],
                ['t' => 'A teacher offers three choices: rebuild here, move the books, or use what still stands.'],
            ],
            'choices' => [
                'e1-fire270.stone' => ['label' => 'Rebuild the Library in stone here'],
                'e1-fire270.serapeum' => ['label' => 'Move the archive to the Serapeum'],
                'e1-fire270.harbour' => ['label' => 'Spread the scrolls among harbour strongrooms'],
            ],
        ],
        'e1-caravan' => [
            'caption' => 'Imagined harbour by Claude Lorrain',
            'beats' => [
                ['t' => 'A caravan master unrolls an invoice: eastern copyists have copied our texts and want an arrangement.'],
                ['t' => 'He offers copies for a fee, with the originals named in every copy.'],
                ['t' => 'A young scribe says the texts should go freely, with no fee at all.'],
            ],
            'choices' => [
                'e1-caravan.contract' => ['label' => 'Sign the contract'],
                'e1-caravan.open' => ['label' => 'Send the texts freely with no fee'],
                'e1-caravan.diagrams' => ['label' => 'Send Hero’s drawings with the caravan'],
            ],
        ],
        'e1-edict' => [
            'caption' => 'Diagram of a hidden door',
            'beats' => [
                ['t' => 'A herald reads an order in the square, and copies are nailed to the magistrates’ doors.'],
                ['t' => 'It says books used in worship must be handed in and destroyed, and names the Library’s shelves.'],
                ['t' => 'The teachers gather shelf lists: some books are copies, some are the only copy left.'],
            ],
            'choices' => [
                'e1-edict.duplicates' => ['label' => 'Hand over the duplicate copies'],
                'e1-edict.hidden' => ['label' => 'Hide the shelves behind a false wall'],
                'e1-edict.bargain' => ['label' => 'Bargain for a full written list'],
            ],
        ],
        'e1-list' => [
            'caption' => 'Greek Psalms on torn papyrus',
            'beats' => [
                ['t' => 'A new order relaxes the old one, and books held by the magistrate are returned to their owners.'],
                ['t' => 'The bishop keeps a two-column list: what came back and what is still missing.'],
                ['t' => 'At the bottom, a geometry copy bears a copyist’s mark from the fever years.'],
            ],
            'choices' => [
                'e1-list.publish' => ['label' => 'Publish the list and name the copyists'],
                'e1-list.copy' => ['label' => 'Copy the missing books at once'],
                'e1-list.reveal' => ['label' => 'Show the bishop what the false wall hid'],
            ],
        ],
        'e1-tide' => [
            'caption' => 'The Pharos lighthouse, 1572',
            'beats' => [
                ['t' => 'On a summer morning the sea pulls back, leaving the harbour floor bare.'],
                ['t' => 'It returns higher than anyone remembers, lifting boats onto the quay and soaking the lowest rooms.'],
                ['t' => 'Teachers carry wet scrolls into the sun and wonder where the rest should live.'],
            ],
            'choices' => [
                'e1-tide.restore' => ['label' => 'Dry the scrolls and stay here'],
                'e1-tide.uphill' => ['label' => 'Move the books uphill to higher ground'],
            ],
        ],
        'e1-serapeum' => [
            'caption' => 'Thomas Cole’s imagined ruined city',
            'beats' => [
                ['t' => 'The bishop leads workmen to the temple of Serapis, to bring it down.'],
                ['t' => 'A letter says so plainly; lamps still burn inside beside books, statues and a sealed room.'],
                ['t' => 'The workmen start at the roof with axes.'],
            ],
            'choices' => [
                'e1-serapeum.saved' => ['label' => 'Carry the shelves out at night'],
                'e1-serapeum.given' => ['label' => 'Let the temple fall; keep teaching'],
                'e1-serapeum.protest' => ['label' => 'Enter a protest in the city record'],
            ],
        ],
        'e1-letter' => [
            'caption' => 'Greek Psalms on torn papyrus',
            'beats' => [
                ['t' => 'A crate arrives with no sender, holding scrolls marked with the Serapeum’s press.'],
                ['t' => 'Inside, lists dated the day before the temple fell bear a copyist’s mark: a tower with no door.'],
                ['t' => 'An unsigned letter says: keep them, since they could not carry them all and the rest went east.'],
            ],
            'choices' => [
                'e1-letter.open' => ['label' => 'Open the crate and list every scroll'],
                'e1-letter.return' => ['label' => 'Send the crate back unopened'],
                'e1-letter.east' => ['label' => 'Compare the sealed-room list with the crate list'],
            ],
        ],
        'e1-colonnade' => [
            'caption' => 'Painting of Hypatia, 1885',
            'beats' => [
                ['t' => 'Hypatia lectures on mathematics and astronomy in the open air, and students crowd the steps.'],
                ['t' => 'Her pupils come from the city, country towns and the East, and cannot all stay.'],
                ['t' => 'A letter on the lectern asks where they should go when the lectures end.'],
            ],
            'choices' => [
                'e1-colonnade.lodge' => ['label' => 'Lodge the students beside the old archive'],
                'e1-colonnade.east' => ['label' => 'Send the students to schools in the East'],
                'e1-colonnade.copy' => ['label' => 'Set the students to copy damaged scrolls'],
            ],
        ],
        'e1-ledger' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'Four centuries after the fire, the school has been rebuilt, split, moved, closed and is still here.'],
                ['t' => 'Rome’s west is breaking apart; the eastern empire will speak Greek for another thousand years.'],
                ['t' => 'On the desk lies the ledger: what the Library holds, what it lost, and what remains unanswered.'],
            ],
            'choices' => [],
        ],

        /* ============ Era IV — The Age of Global Transformation ============ */
        'e4-press' => [
            'caption' => 'A printing press in Paris',
            'beats' => [
                ['t' => 'A Venetian printer’s agent brings a letter and one printed sheet from a hundred-copy run.'],
                ['t' => 'He wants the Greek texts and book of engines; his press can print a hundred copies of a page a day.'],
                ['t' => 'The agent waits at the customs house while both manuscripts sit on their shelf.'],
            ],
            'choices' => [
                'e4-press.texts' => ['label' => 'Send the texts; keep the engine drawings'],
                'e4-press.both' => ['label' => 'Send the texts and the book of engines'],
                'e4-press.share' => ['label' => 'Sell the engine drawings for a sales share'],
            ],
        ],
        'e4-sea' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'A pilot from the western sea has sailed past the capes of Africa that are only names on old maps.'],
                ['t' => 'He wants copies of the school’s star tables and sea-road map, and will pay in silver.'],
                ['t' => 'A young teacher asks to sail with him and see the open sea.'],
            ],
            'choices' => [
                'e4-sea.sell' => ['label' => 'Sell copies of the tables and map'],
                'e4-sea.keep' => ['label' => 'Give the tables; keep the sea-road map'],
                'e4-sea.sail' => ['label' => 'Send a teacher sailing with him'],
            ],
        ],
        'e4-printed' => [
            'caption' => 'Euclid printed in Venice, 1482',
            'beats' => [
                ['t' => 'A printed Euclid lies open in clean Venetian type, with cut diagrams.'],
                ['t' => 'A student says a copied book costs as much as a donkey, a printed one as much as a meal.'],
                ['t' => 'The school must decide whether to learn the new letters, buy them, or go on as before.'],
            ],
            'choices' => [
                'e4-printed.venice' => ['label' => 'Send two teachers to learn type-setting'],
                'e4-printed.arabic' => ['label' => 'Order a press in the school’s script'],
                'e4-printed.reprint' => ['label' => 'Reprint the European proofs with corrections'],
            ],
        ],
        'e4-cape' => [
            'caption' => 'English ships and the Spanish Armada',
            'beats' => [
                ['t' => 'Portuguese ships have sailed round Africa to India’s pepper coast, and pepper prices have doubled.'],
                ['t' => 'The Venetian galleys have not arrived; the harbour depends on the southern sea road.'],
                ['t' => 'The school is asked what it can teach and draw to keep the port in the trade.'],
            ],
            'choices' => [
                'e4-cape.school' => ['label' => 'Open a navigation school for pilots'],
                'e4-cape.book' => ['label' => 'Write a Red Sea chart book'],
                'e4-cape.south' => ['label' => 'Send an astronomer south with the convoy'],
            ],
        ],
        'e4-charts' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'A Red Sea merchant brings an oilcloth chart from a pilot who traded between the Gulf and India.'],
                ['t' => 'It marks capes, shoals and soundings in a hand customs cannot read.'],
                ['t' => 'The merchant offers it for sale; the school can copy it, keep its owner, or give it to the harbour.'],
            ],
            'choices' => [
                'e4-charts.copy' => ['label' => 'Copy the chart with a pilots’ key'],
                'e4-charts.taught' => ['label' => 'Hire the chart’s owner to teach'],
                'e4-charts.give' => ['label' => 'Give the chart to the harbour office'],
            ],
        ],
        'e4-ottoman' => [
            'caption' => 'Diagram of a sealed door',
            'beats' => [
                ['t' => 'The Mamluk sultanate has ended; Ottoman rule now reaches Egypt from Cairo and Istanbul.'],
                ['t' => 'A surveyor writes down every plot, rent and deed to learn what the province is worth.'],
                ['t' => 'The school’s lands rest on an old deed a clerk says must be read again under the new law.'],
            ],
            'choices' => [
                'e4-ottoman.waqf' => ['label' => 'Ask for the deed confirmed as waqf'],
                'e4-ottoman.clerks' => ['label' => 'Offer the governor trained clerks'],
                'e4-ottoman.fees' => ['label' => 'Stay free and live on student fees'],
            ],
        ],
        'e4-survey' => [
            'caption' => 'Greek Psalms on torn papyrus',
            'beats' => [
                ['t' => 'The surveyor’s register lists every plot’s number, rent and mark in a clerk’s quick hand.'],
                ['t' => 'Beside the school’s deed, “waqf” has been struck through with one stroke.'],
                ['t' => 'The clerk says it may be a mistake or a taxable valuation, and asks for the school’s papers.'],
            ],
            'choices' => [
                'e4-survey.confirm' => ['label' => 'Find the old deed and re-enter it'],
                'e4-survey.tax' => ['label' => 'Accept the valuation and pay the tax'],
                'e4-survey.trust' => ['label' => 'Tie the land to two merchant trustees'],
            ],
        ],
        'e4-atlas' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'A merchant brings a printed atlas from Antwerp: fifty-three maps gathered from sailors and scholars.'],
                ['t' => 'Africa’s coast is new, the Americas appear, and the Nile’s sources are still unknown.'],
                ['t' => 'The atlas is expensive; a printed globe in a wooden stand is for sale beside it.'],
            ],
            'choices' => [
                'e4-atlas.buy' => ['label' => 'Buy the atlas and printed globe'],
                'e4-atlas.teach' => ['label' => 'Make map-reading part of every course'],
                'e4-atlas.copy' => ['label' => 'Copy and sell harbour maps'],
            ],
        ],
        'e4-north' => [
            'caption' => 'Imagined harbour by Claude Lorrain',
            'beats' => [
                ['t' => 'English and Dutch ships bring cloth, tin, herring and printed books, wanting coffee, pepper and flax.'],
                ['t' => 'They carry a telescope and treaty terms, asking for a consul to judge their people and settle taxes.'],
                ['t' => 'Coffee arrives in northern-sealed sacks; the governor’s clerk asks the school to read the terms.'],
            ],
            'choices' => [
                'e4-north.consul' => ['label' => 'Grant a consul’s bench and fixed rate'],
                'e4-north.customs' => ['label' => 'Trade through customs, with no consul'],
                'e4-north.charts' => ['label' => 'Trade charts for their printed sea books'],
            ],
        ],
        'e4-coffee' => [
            'caption' => 'Imagined harbour by Claude Lorrain',
            'beats' => [
                ['t' => 'The scroll fixes the coffee tax for seven years, paid at the quay.'],
                ['t' => 'Two streets away, a coffee house draws merchants, clerks and students to talk of prices, ships and stars.'],
                ['t' => 'The governor’s clerk asks the school: market, school, or trouble to the quarter?'],
            ],
            'choices' => [
                'e4-coffee.open' => ['label' => 'Keep a school table at the coffee house'],
                'e4-coffee.tax' => ['label' => 'Write a fair coffee tax table'],
                'e4-coffee.closed' => ['label' => 'Advise closing the coffee houses'],
            ],
        ],
        'e4-type' => [
            'caption' => 'A printing press in Paris',
            'beats' => [
                ['t' => 'In the capital, a scholar has set up a press with Arabic letters and printed a book and a sea map.'],
                ['t' => 'He asks for manuscripts worth printing and readers to check proofs, promising cheaper books across Egypt.'],
                ['t' => 'Master copyists fear losing work, and the governor says Istanbul is watching.'],
            ],
            'choices' => [
                'e4-type.send' => ['label' => 'Send manuscripts and proofreaders to the press'],
                'e4-type.bought' => ['label' => 'Buy the printed books and teach from them'],
                'e4-type.own' => ['label' => 'Set up the school’s own small press'],
            ],
        ],
        'e4-figures' => [
            'caption' => 'Diagram of Hero’s aeolipile',
            'beats' => [
                ['t' => 'A parcel from the capital holds a printed book of machines with fold-out plates.'],
                ['t' => 'Its manuscript came from an Alexandrian family; the catalogue title was the book of engines, printed at last.'],
                ['t' => 'The plates are not all correct: one lever is reversed and a pump is missing a valve.'],
            ],
            'choices' => [
                'e4-figures.correct' => ['label' => 'Check the plates and send corrections'],
                'e4-figures.subscribe' => ['label' => 'Subscribe to every book the press prints'],
                'e4-figures.catalogue' => ['label' => 'Print a catalogue for other libraries'],
            ],
        ],
        'e4-institute' => [
            'caption' => 'Euclid printed in Venice, 1482',
            'beats' => [
                ['t' => 'A French army has taken Cairo, bringing scholars, printing presses, paper, instruments and Arabic type.'],
                ['t' => 'Their institute is measuring the Nile, drawing monuments and printing an Arabic news sheet.'],
                ['t' => 'They ask for the school’s books, star tables and teachers; the army pays for paper but will not stay for ever.'],
            ],
            'choices' => [
                'e4-institute.join' => ['label' => 'Open the school’s books to the commission'],
                'e4-institute.hide' => ['label' => 'Hide the rare books in the Delta'],
                'e4-institute.press' => ['label' => 'Print a city news sheet on their press'],
            ],
        ],
        'e4-scholars' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'The institute’s tables hold maps of the Nile, pyramid drawings and rubbings of stone inscriptions.'],
                ['t' => 'A French scholar shows a rubbing from Rashid: one text in three scripts, one Greek.'],
                ['t' => 'There is work for all: a technical dictionary, a river survey and hand-copies before the army leaves.'],
            ],
            'choices' => [
                'e4-scholars.dictionary' => ['label' => 'Help make a French–Arabic technical dictionary'],
                'e4-scholars.survey' => ['label' => 'Join the Nile survey and keep copies'],
                'e4-scholars.stay' => ['label' => 'Send one teacher only'],
            ],
        ],
        'e4-cellar' => [
            'caption' => 'Diagram of a sealed door',
            'beats' => [
                ['t' => 'Crates lie on straw in a dry cellar; a farm family brings bread and tells no one.'],
                ['t' => 'A clerk offers copies of a three-script stone found at Rashid and can bring one.'],
                ['t' => 'The school must take the copy, keep the cellar shut, or trade a book for drawings.'],
            ],
            'choices' => [
                'e4-cellar.copy' => ['label' => 'Copy its three scripts by hand'],
                'e4-cellar.wait' => ['label' => 'Keep the cellar shut until the army leaves'],
                'e4-cellar.share' => ['label' => 'Trade a hidden book for their drawings'],
            ],
        ],
        'e4-gazette' => [
            'caption' => 'A printing press in Paris',
            'beats' => [
                ['t' => 'The Cairo press prints two Arabic sheets a week: grain prices, sailing dates, orders and school pieces.'],
                ['t' => 'Someone brings a rubbing of the three-script stone from Rashid and asks whether to print it.'],
                ['t' => 'The army is talking of leaving; whoever stays will decide what the press prints.'],
            ],
            'choices' => [
                'e4-gazette.continue' => ['label' => 'Keep the news sheet going'],
                'e4-gazette.stone' => ['label' => 'Print the stone’s scripts and the grammar'],
                'e4-gazette.close' => ['label' => 'Print three more issues, then close'],
            ],
        ],
        'e4-bulaq' => [
            'caption' => 'Bulaq Press dictionary, 1872',
            'beats' => [
                ['t' => 'Egypt’s new ruler is building the Bulaq press, opening schools, and digging a Nile canal to Alexandria.'],
                ['t' => 'He asks for the school’s books, star tables and book of engines, and a course for every school.'],
                ['t' => 'On the quay sits a steam engine from England; the Suez road is being surveyed.'],
            ],
            'choices' => [
                'e4-bulaq.hand' => ['label' => 'Give the new schools books and teachers'],
                'e4-bulaq.branch' => ['label' => 'Keep the old school; add evening classes'],
                'e4-bulaq.printers' => ['label' => 'Send printers to the Bulaq press'],
            ],
        ],
        'e4-ledger' => [
            'caption' => 'A printing press in Paris',
            'beats' => [
                ['t' => 'Four centuries later, the school has set type, printed maps and kept its shelves through two empires.'],
                ['t' => 'Steam engines, railways and steamships are measuring the world again; a Red Sea canal is talked of.'],
                ['t' => 'On the desk lies the ledger: questions answered, and two the school still cannot close.'],
            ],
            'choices' => [],
        ],
    ],
];

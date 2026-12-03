import json, io, os

VB_W, VB_H = 780, 560
# Attachment IDs uploaded earlier, by what the photo shows.
PH = {'primary-bedroom':80,'primary-bath':81,'closet':82,'bedroom-2':83,'bedroom-3':84,
      'bath-2':85,'laundry':86,'entry':87,'kitchen':88,'dining':89,'living':90,
      'garage':91,'outdoor':92,'living-open':93}

# Each plan: outline, then rooms. A room is (kind, label, dims, rect, photo, note).
# kind: room | garage | outdoor | hall  — hall and unlabelled space carry no hotspot.
PLANS = {
 40: dict(title='Rossmoor Classic', note='Single story, 1,850 sq ft living space, attached two-car garage.',
   outline=(40,130,520,380), door=(250,507,60),
   markers=[('Front door',280,534),('Driveway',660,534),('Street side',40,534)],
   rooms=[
     ('outdoor','Back yard','',(330,30,230,90),'outdoor','Lawn and a covered patio off the kitchen.'),
     ('room','Primary bedroom',"17' x 15'",(60,150,170,150),'primary-bedroom','Room for a king, with the yard on the quiet side.'),
     ('room','Primary bath',"10' x 9'",(60,300,100,90),'primary-bath','Double vanity and a walk-in shower.'),
     ('room','Closet','',(160,300,70,90),'closet','Walk-in off the primary bedroom.'),
     ('room','Bedroom 2',"14' x 10'",(60,390,170,100),'bedroom-2','Queen bed with the window onto the side yard.'),
     ('room','Bedroom 3',"12' x 12'",(230,150,100,150),'bedroom-3','Doubles as an office on the hall side.'),
     ('hall','','',(230,300,40,190),None,None),
     ('room','Bath 2',"8' x 9'",(270,300,60,90),'bath-2','Tub and shower combination off the hall.'),
     ('room','Kitchen',"12' x 16'",(330,150,120,160),'kitchen','Counters down both walls, breakfast end by the window.'),
     ('room','Dining',"9' x 16'",(450,150,90,160),'dining','Table for six with the yard just beyond.'),
     ('room','Living room',"21' x 18'",(330,310,210,180),'living','Wide front room with the fireplace on the long wall.'),
     ('garage','Two-car garage',"21' x 21'",(560,280,200,210),'garage','Two cars with storage along the back wall.'),
   ]),

 41: dict(title='Huntington Harbour Waterfront', note='Two storey, 3,200 sq ft living space, private dock.',
   outline=(40,140,560,360), door=(60,497,60),
   markers=[('Front door',90,524),('Water side',110,60),('Street side',640,534)],
   rooms=[
     ('outdoor','Dock','',(220,30,260,80),'outdoor','Private dock off the back deck.'),
     ('outdoor','Deck','',(160,110,380,25),None,None),
     ('room','Living room',"24' x 20'",(160,160,220,200),'living','Glass along the water side, so the channel is the view.'),
     ('room','Dining',"16' x 20'",(380,160,140,200),'dining','Table for eight with the dock just beyond it.'),
     ('room','Kitchen',"16' x 14'",(380,360,140,130),'kitchen','Island with seating, looking back over the water.'),
     ('room','Primary bedroom',"18' x 16'",(60,160,100,200),'primary-bedroom','Upstairs, facing the water.'),
     ('room','Primary bath',"10' x 9'",(60,360,100,80),'primary-bath','Double vanity with a soaking tub.'),
     ('room','Laundry','',(60,440,100,50),'laundry','Off the hall on the bedroom side.'),
     ('hall','','',(160,360,60,130),None,None),
     ('room','Entry',"9' x 9'",(220,360,80,130),'entry','Double doors from the street side.'),
     ('room','Bath 2',"8' x 8'",(300,360,80,130),'bath-2','Guest bath between the entry and the kitchen.'),
     ('garage','Three-car garage',"30' x 21'",(600,280,160,210),'garage','Three bays with the workshop end at the back.'),
   ]),

 42: dict(title='Los Alamitos Townhome', note='Upper floor of two, 1,400 sq ft living space, attached garage below.',
   outline=(220,110,420,400), door=(380,507,60),
   markers=[('Stairs down',250,534),('Upper floor shown',120,60)],
   rooms=[
     ('outdoor','Balcony','',(240,30,300,60),'outdoor','Runs the width of the living room.'),
     ('room','Living room',"18' x 15'",(240,130,300,150),'living','Open to the kitchen, stairs along the back wall.'),
     ('room','Kitchen',"13' x 11'",(240,280,160,110),'kitchen','Island with seating for three.'),
     ('room','Dining',"11' x 11'",(400,280,140,110),'dining','Sits between the kitchen and the balcony doors.'),
     ('room','Primary bedroom',"15' x 12'",(240,390,170,110),'primary-bedroom','Back of the plan, away from the street.'),
     ('room','Bedroom 2',"11' x 11'",(410,390,130,110),'bedroom-2','Second bedroom upstairs, good as an office.'),
     ('room','Laundry','',(560,390,80,110),'laundry','Upstairs, between the two bedrooms.'),
     ('room','Primary bath',"9' x 8'",(560,280,80,110),'primary-bath','Single vanity with a walk-in shower.'),
     ('room','Bath 2',"8' x 7'",(560,130,80,150),'bath-2','Off the hall, by the second bedroom.'),
   ]),

 43: dict(title='Main Street Condo', note='Single level, 1,150 sq ft, one assigned parking space.',
   outline=(140,150,480,330), door=(170,477,60),
   markers=[('Front door',200,504),('Main Street side',160,100)],
   rooms=[
     ('outdoor','Balcony','',(300,60,240,70),'outdoor','Looks down onto Main Street.'),
     ('room','Living room',"19' x 15'",(300,170,300,150),'living','One open room with the balcony doors at the end.'),
     ('room','Kitchen',"13' x 9'",(160,170,140,90),'kitchen','Galley along one wall with a breakfast bar.'),
     ('room','Dining',"10' x 9'",(160,260,140,60),'dining','Sits between the kitchen and the living room.'),
     ('room','Bedroom',"14' x 12'",(160,320,180,140),'primary-bedroom','Quiet side of the building, away from Main Street.'),
     ('room','Bedroom 2',"11' x 10'",(340,320,140,140),'bedroom-2','Second bedroom or a study.'),
     ('room','Bath',"8' x 8'",(480,320,120,80),'primary-bath','Single vanity with the tub under the window.'),
     ('room','Laundry','',(480,400,120,60),'laundry','Stacked washer and dryer in the hall closet.'),
   ]),

 44: dict(title='Mile Square Townhome', note='Two storey, 1,450 sq ft living space, enclosed patio.',
   outline=(230,120,400,390), door=(370,507,60),
   markers=[('Front door',400,534),('Green belt',130,60)],
   rooms=[
     ('outdoor','Patio','',(250,30,280,60),'outdoor','Enclosed patio off the kitchen.'),
     ('room','Kitchen',"12' x 11'",(250,140,150,110),'kitchen','Opens to the dining end, patio through the slider.'),
     ('room','Dining',"11' x 11'",(400,140,130,110),'dining','Between the kitchen and the front room.'),
     ('room','Living room',"19' x 14'",(250,250,280,140),'living','Front room looking onto the green belt.'),
     ('room','Entry',"8' x 8'",(250,390,120,110),'entry','Bench and hooks by the front door.'),
     ('room','Primary bedroom',"15' x 13'",(370,390,160,110),'primary-bedroom','Upstairs with its own bath.'),
     ('room','Primary bath',"9' x 8'",(550,140,80,110),'primary-bath','Vanity and a walk-in shower.'),
     ('room','Bedroom 2',"11' x 10'",(550,250,80,140),'bedroom-2','Second bedroom at the back.'),
     ('room','Laundry','',(550,390,80,110),'laundry','Upstairs by the bedrooms.'),
   ]),

 45: dict(title='Beach Boulevard Condo', note='Single level, 720 sq ft, corner unit.',
   outline=(200,170,380,290), door=(230,457,60),
   markers=[('Front door',260,484),('Corner unit',200,110)],
   rooms=[
     ('outdoor','Balcony','',(330,80,220,70),'outdoor','Tucked out of the wind on the corner.'),
     ('room','Living room',"17' x 13'",(330,190,230,130),'living','Corner unit, so windows on two sides.'),
     ('room','Kitchen',"11' x 8'",(220,190,110,80),'kitchen','Counters on two walls with room for a small table.'),
     ('room','Dining',"8' x 7'",(220,270,110,50),'dining','Breakfast table by the kitchen window.'),
     ('room','Bedroom',"13' x 11'",(220,320,190,120),'primary-bedroom','Set back from the boulevard.'),
     ('room','Closet','',(410,320,70,120),'closet','Walk-in off the bedroom.'),
     ('room','Bath',"8' x 7'",(480,320,80,120),'primary-bath','Tub and shower with a single vanity.'),
   ]),

 46: dict(title='La Palma Corner Home', note='Single story, 1,250 sq ft living space, corner lot.',
   outline=(60,150,420,340), door=(260,487,60),
   markers=[('Front door',290,514),('Corner lot',600,80),('Side street',520,514)],
   rooms=[
     ('outdoor','Yard','',(60,40,420,90),'outdoor','Wraps two sides of the house.'),
     ('room','Living room',"18' x 14'",(80,170,220,140),'living','Light from the front and the side.'),
     ('room','Kitchen',"12' x 11'",(300,170,160,140),'kitchen','Range on the outside wall, window over the sink.'),
     ('room','Primary bedroom',"14' x 12'",(80,310,180,160),'primary-bedroom','Back of the house, away from the corner.'),
     ('room','Bedroom 2',"11' x 10'",(260,310,120,160),'bedroom-2','Second bedroom or a study.'),
     ('hall','','',(380,310,30,160),None,None),
     ('room','Bath',"8' x 8'",(410,310,50,80),'primary-bath','Single vanity with a tub.'),
     ('room','Laundry','',(410,390,50,80),'laundry','Off the hall by the back door.'),
     ('garage','Garage',"21' x 12'",(480,340,180,130),'garage','Single bay with storage behind.'),
   ]),
}

FILL = {'room':'#FBF8F4','garage':'#E2D7CA','hall':'#FBF8F4','outdoor':'none'}

def svg(plan):
    ox, oy, ow, oh = plan['outline']
    p = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {VB_W} {VB_H}" width="{VB_W}" height="{VB_H}">']
    p.append(f'<rect x="0" y="0" width="{VB_W}" height="{VB_H}" fill="#F3EDE5"/>')
    for kind, label, dims, (x, y, w, h), _photo, _note in plan['rooms']:
        if kind == 'outdoor':
            p.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="4" fill="none" stroke="#6E655E" stroke-width="1.5" stroke-dasharray="4 4"/>')
            if label:
                p.append(f'<text x="{x+w/2}" y="{y+h/2+5}" text-anchor="middle" font-family="Georgia,serif" font-size="15" fill="#6E655E">{label}</text>')
            continue
        stroke = 'none' if kind == 'hall' else '#6E655E'
        p.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="{FILL[kind]}" stroke="{stroke}" stroke-width="1.5"/>')
        if label:
            cy = y + h/2
            # Shrink a label that would run past the walls of a narrow room.
            fs = 16 if len(label) * 8.3 <= w - 10 else max(10, int((w - 10) / (len(label) * 0.52)))
            fs = min(16, fs)
            ds = 13 if fs >= 14 else max(9, fs - 2)
            p.append(f'<text x="{x+w/2}" y="{cy + (0 if not dims else -4)}" text-anchor="middle" font-family="Georgia,serif" font-size="{fs}" fill="#2D2A28">{label}</text>')
            if dims:
                p.append(f'<text x="{x+w/2}" y="{cy+16}" text-anchor="middle" font-family="Helvetica,Arial,sans-serif" font-size="{ds}" fill="#4A4440">{dims}</text>')
    p.append(f'<rect x="{ox}" y="{oy}" width="{ow}" height="{oh}" fill="none" stroke="#2D2A28" stroke-width="3"/>')
    dx, dy, dw = plan['door']
    p.append(f'<rect x="{dx}" y="{dy}" width="{dw}" height="6" fill="#BF5711"/>')
    for text, mx, my in plan['markers']:
        anchor = 'middle' if 40 < mx < VB_W - 60 else ('start' if mx <= 40 else 'end')
        p.append(f'<text x="{mx}" y="{my}" text-anchor="{anchor}" font-family="Helvetica,Arial,sans-serif" font-size="13" fill="#6E655E">{text}</text>')
    p.append('</svg>')
    return '\n'.join(p)

def pct(v, total): return round(v / total * 100, 2)

os.makedirs('/tmp/plans/out', exist_ok=True)
manifest = {}
for pid, plan in PLANS.items():
    io.open(f'/tmp/plans/out/{pid}.svg', 'w', encoding='utf-8').write(svg(plan))
    rooms = []
    for kind, label, dims, (x, y, w, h), photo, note in plan['rooms']:
        if not photo or not label:
            continue
        rooms.append({'image': PH[photo], 'label': label, 'note': note,
                      'x': pct(x, VB_W), 'y': pct(y, VB_H), 'w': pct(w, VB_W), 'h': pct(h, VB_H)})
    manifest[str(pid)] = {'note': plan['note'], 'rooms': rooms}

io.open('/tmp/plans/manifest.json', 'w', encoding='utf-8').write(json.dumps(manifest))
print('plans:', len(PLANS))
for k, v in manifest.items():
    print(' ', k, PLANS[int(k)]['title'], '->', len(v['rooms']), 'rooms with a spot')

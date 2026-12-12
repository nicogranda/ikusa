from pathlib import Path
p=Path('../../public_html/admin')
Path('../IKUSA.html').write_text('<!doctype html><meta charset=utf-8><meta name="viewport" content="width=device-width, initial-scale=1"><title>IKUSA Mail · Demo</title><style>'+ (p/'inbox.css').read_text()+'</style><div id="root"></div><script>'+(p/'inbox.js').read_text().replace('</script','<\\/script')+'</script>')

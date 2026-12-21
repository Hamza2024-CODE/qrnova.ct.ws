import 'package:flutter/material.dart';

class BarcodeResult {
  const BarcodeResult({required this.pattern, required this.display, required this.format});
  final String pattern;
  final String display;
  final String format;
}

/// Pure-Dart standards-compliant 1D Barcode encoder (all 10 QRNova formats).
class BarcodeEncoderDart {
  static const List<String> formats = [
    'EAN-13',
    'EAN-8',
    'UPC-A',
    'UPC-E',
    'Code 128',
    'Code 39',
    'Code 93',
    'ITF-14',
    'Codabar',
    'ITF',
  ];

  static const _eanL = ['0001101','0011001','0010011','0111101','0100011','0110001','0101111','0111011','0110111','0001011'];
  static const _eanG = ['0100111','0110011','0011011','0100001','0011101','0111001','0000101','0010001','0001001','0010111'];
  static const _eanR = ['1110010','1100110','1101100','1000010','1011100','1001110','1010000','1000100','1001000','1110100'];
  static const _eanParity = ['LLLLLL','LLGLGG','LLGGLG','LLGGGL','LGLLGG','LGGLLG','LGGGLL','LGLGLG','LGLGGL','LGGLGL'];

  static const Map<String, String> _code39 = {
    '0':'nnnwwnwnn','1':'wnnwnnnnw','2':'nnwwnnnnw','3':'wnwwnnnnn','4':'nnnwwnnnw',
    '5':'wnnwwnnnn','6':'nnwwwnnnn','7':'nnnwnnwnw','8':'wnnwnnwnn','9':'nnwwnnwnn',
    'A':'wnnnnwnnw','B':'nnwnnwnnw','C':'wnwnnwnnn','D':'nnnnwwnnw','E':'wnnnwwnnn',
    'F':'nnwnwwnnn','G':'nnnnnwwnw','H':'wnnnnwwnn','I':'nnwnnwwnn','J':'nnnnwwwnn',
    'K':'wnnnnnnww','L':'nnwnnnnww','M':'wnwnnnnwn','N':'nnnnwnnww','O':'wnnnwnnwn',
    'P':'nnwnwnnwn','Q':'nnnnnnwww','R':'wnnnnnwwn','S':'nnwnnnwwn','T':'nnnnwnwwn',
    'U':'wwnnnnnnw','V':'nwwnnnnnw','W':'wwwnnnnnn','X':'nwnnwnnnw','Y':'wwnnwnnnn',
    'Z':'nwwnwnnnn','-':'nwnnnnwnw','.':'wwnnnnwnn',' ':'nwwnnnwnn',r'$':'nwnwnwnnn',
    '/':'nwnwnnnwn','+':'nwnnnwnwn','%':'nnnwnwnwn','*':'nwnnwnwnn',
  };

  static const List<String> _code93Keys = [
    '0','1','2','3','4','5','6','7','8','9',
    'A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z',
    '-','.',' ',r'$','/','+','%',
  ];
  static const List<String> _code93Pats = [
    '100010100','101001000','101000100','101000010','100101000',
    '100100100','100100010','101010000','100010010','100001010',
    '110101000','110100100','110100010','110010100','110010010',
    '110001010','101101000','101100100','101100010','100110100',
    '100011010','101011000','101001100','101000110','100101100',
    '100010110','110110100','110110010','110101100','110100110',
    '110010110','110011010','101101100','101100110','100110110',
    '100111010','100101110','111010100','111010010','111001010',
    '101101110','101110110','110101110',
  ];

  static const _itfDigits = ['nnwwn','wnnnw','nwnnw','wwnnn','nnwnw','wnwnn','nwwnn','nnnww','wnnwn','nwnwn'];

  static const Map<String, String> _codabar = {
    '0':'101010011','1':'101011001','2':'101001011','3':'110010101','4':'101101001',
    '5':'110101001','6':'100101011','7':'100101101','8':'100110101','9':'110100101',
    '-':'101001101',r'$':'101100101',':':'1101011011','/':'1101101011','.':'1101101101',
    '+':'1011011011','A':'1011001001','B':'1001001011','C':'1010010011','D':'1010011001',
  };

  static const List<String> _code128 = [
    '11011001100','11001101100','11001100110','10010011000','10010001100','10001001100','10011001000','10011000100','10001100100','11001001000',
    '11001000100','11000100100','10110011100','10011011100','10011001110','10111001100','10011101100','10011100110','11001110010','11001011100',
    '11001001110','11011100100','11001110100','11101101110','11101001100','11100101100','11100100110','11101100100','11100110100','11100110010',
    '11011011000','11011000110','11000110110','10100011000','10001011000','10001000110','10110001000','10001101000','10001100010','11010001000',
    '11000101000','11000100010','10110111000','10110001110','10001101110','10111011000','10111000110','10001110110','11101110110','11010001110',
    '11000101110','11011101000','11011100010','11011101110','11101011000','11101000110','11100010110','11101101000','11101100010','11100011010',
    '11101111010','11001000010','11110001010','10100110000','10100001100','10010110000','10010000110','10000101100','10000100110','10110010000',
    '10110000100','10011010000','10011000010','10000110100','10000110010','11000010010','11001010000','11110111010','11000010100','10001111010',
    '10100111100','10010111100','10010011110','10111100100','10011110100','10011110010','11110100100','11110010100','11110010010','11011011110',
    '11011110110','11110110110','10101111000','10100011110','10001011110','10111101000','10111100010','11110101000','11110100010','10111011110',
    '10111101110','11101011110','11110101110','11010000100','11010010000','11010011100','1100011101011',
  ];

  static String gs1CheckDigit(String digits) {
    int sum = 0;
    for (int i = 0; i < digits.length; i++) {
      final d = int.parse(digits[digits.length - 1 - i]);
      sum += (i % 2 == 0) ? d * 3 : d;
    }
    return ((10 - (sum % 10)) % 10).toString();
  }

  static BarcodeResult encode(String format, String raw) {
    final data = raw.trim();
    switch (format) {
      case 'EAN-13':
        if (!RegExp(r'^\d{12,13}$').hasMatch(data)) {
          throw ArgumentError('EAN-13 requires 12 or 13 digits.');
        }
        final check = gs1CheckDigit(data.substring(0, 12));
        if (data.length == 13 && data[12] != check) {
          throw ArgumentError('Invalid EAN-13 check digit (expected $check).');
        }
        final full = '${data.substring(0, 12)}$check';
        final parity = _eanParity[int.parse(full[0])];
        final b = StringBuffer('101');
        for (int i = 1; i <= 6; i++) {
          final d = int.parse(full[i]);
          b.write(parity[i - 1] == 'L' ? _eanL[d] : _eanG[d]);
        }
        b.write('01010');
        for (int i = 7; i <= 12; i++) {
          b.write(_eanR[int.parse(full[i])]);
        }
        b.write('101');
        return BarcodeResult(pattern: b.toString(), display: full, format: 'EAN-13');

      case 'EAN-8':
        if (!RegExp(r'^\d{7,8}$').hasMatch(data)) {
          throw ArgumentError('EAN-8 requires 7 or 8 digits.');
        }
        final check = gs1CheckDigit(data.substring(0, 7));
        if (data.length == 8 && data[7] != check) {
          throw ArgumentError('Invalid EAN-8 check digit (expected $check).');
        }
        final full = '${data.substring(0, 7)}$check';
        final b = StringBuffer('101');
        for (int i = 0; i < 4; i++) {
          b.write(_eanL[int.parse(full[i])]);
        }
        b.write('01010');
        for (int i = 4; i < 8; i++) {
          b.write(_eanR[int.parse(full[i])]);
        }
        b.write('101');
        return BarcodeResult(pattern: b.toString(), display: full, format: 'EAN-8');

      case 'UPC-A':
        if (!RegExp(r'^\d{11,12}$').hasMatch(data)) {
          throw ArgumentError('UPC-A requires 11 or 12 digits.');
        }
        final check = gs1CheckDigit(data.substring(0, 11));
        if (data.length == 12 && data[11] != check) {
          throw ArgumentError('Invalid UPC-A check digit (expected $check).');
        }
        final full = '${data.substring(0, 11)}$check';
        final ean = encode('EAN-13', '0$full');
        return BarcodeResult(pattern: ean.pattern, display: full, format: 'UPC-A');

      case 'UPC-E':
        if (!RegExp(r'^\d{7,8}$').hasMatch(data) || (data[0] != '0' && data[0] != '1')) {
          throw ArgumentError('UPC-E requires 7–8 digits starting with 0 or 1.');
        }
        final body = data.substring(0, 7);
        final full = '$body${gs1CheckDigit(body)}';
        final b = StringBuffer('101');
        for (int i = 1; i <= 6; i++) {
          final d = int.parse(full[i]);
          b.write(i % 2 == 0 ? _eanG[d] : _eanL[d]);
        }
        b.write('010101');
        return BarcodeResult(pattern: b.toString(), display: full, format: 'UPC-E');

      case 'Code 128':
        if (data.isEmpty) throw ArgumentError('Code 128 cannot be empty.');
        final codes = <int>[104];
        int sum = 104;
        for (int i = 0; i < data.length; i++) {
          final unit = data.codeUnitAt(i);
          if (unit < 32 || unit > 126) {
            throw ArgumentError('Code 128 supports printable ASCII characters only.');
          }
          final v = unit - 32;
          codes.add(v);
          sum += v * (i + 1);
        }
        codes.add(sum % 103);
        codes.add(106);
        return BarcodeResult(pattern: codes.map((c) => _code128[c]).join(), display: data, format: 'Code 128');

      case 'Code 39':
        final u = data.toUpperCase();
        if (u.isEmpty || !RegExp(r'^[0-9A-Z\-. $/+%]+$').hasMatch(u)) {
          throw ArgumentError('Code 39 supports 0-9, A-Z, space, and -.\$/+%.');
        }
        final full = '*$u*';
        final b = StringBuffer();
        for (int i = 0; i < full.length; i++) {
          final seq = _code39[full[i]]!;
          for (int j = 0; j < 9; j++) {
            final bar = j % 2 == 0 ? '1' : '0';
            b.write(seq[j] == 'w' ? '$bar$bar' : bar);
          }
          if (i < full.length - 1) b.write('0');
        }
        return BarcodeResult(pattern: b.toString(), display: u, format: 'Code 39');

      case 'Code 93':
        final u = data.toUpperCase();
        if (u.isEmpty || !RegExp(r'^[0-9A-Z\-. $/+%]+$').hasMatch(u)) {
          throw ArgumentError('Code 93 supports 0-9, A-Z, space, and -.\$/+%.');
        }
        final vals = <int>[for (final ch in u.split('')) _code93Keys.indexOf(ch)];
        int cSum = 0, w = 1;
        for (int i = vals.length - 1; i >= 0; i--) {
          cSum += vals[i] * w;
          w = (w == 20) ? 1 : w + 1;
        }
        vals.add(cSum % 47);
        int kSum = 0;
        w = 1;
        for (int i = vals.length - 1; i >= 0; i--) {
          kSum += vals[i] * w;
          w = (w == 15) ? 1 : w + 1;
        }
        vals.add(kSum % 47);
        final b = StringBuffer('101011110');
        for (final v in vals) {
          b.write(_code93Pats[v]);
        }
        b.write('1010111101');
        return BarcodeResult(pattern: b.toString(), display: u, format: 'Code 93');

      case 'ITF-14':
        if (!RegExp(r'^\d{13,14}$').hasMatch(data)) {
          throw ArgumentError('ITF-14 requires 13 or 14 digits.');
        }
        final check = gs1CheckDigit(data.substring(0, 13));
        if (data.length == 14 && data[13] != check) {
          throw ArgumentError('Invalid ITF-14 check digit (expected $check).');
        }
        final r = encode('ITF', '${data.substring(0, 13)}$check');
        return BarcodeResult(pattern: r.pattern, display: r.display, format: 'ITF-14');

      case 'ITF':
        if (!RegExp(r'^\d+$').hasMatch(data)) {
          throw ArgumentError('ITF requires digits only.');
        }
        final full = data.length.isOdd ? '0$data' : data;
        final b = StringBuffer('1010');
        for (int i = 0; i < full.length; i += 2) {
          final barSeq = _itfDigits[int.parse(full[i])];
          final spcSeq = _itfDigits[int.parse(full[i + 1])];
          for (int j = 0; j < 5; j++) {
            b.write(barSeq[j] == 'w' ? '11' : '1');
            b.write(spcSeq[j] == 'w' ? '00' : '0');
          }
        }
        b.write('1101');
        return BarcodeResult(pattern: b.toString(), display: full, format: 'ITF');

      case 'Codabar':
        final u = data.toUpperCase();
        if (u.isEmpty || !RegExp(r'^[0-9\-$:/.+ABCD]+$').hasMatch(u)) {
          throw ArgumentError('Codabar supports 0-9, -\$:/ .+, and A-D.');
        }
        final full = ['A', 'B', 'C', 'D'].contains(u[0]) ? u : 'A${u}A';
        final b = StringBuffer();
        for (int i = 0; i < full.length; i++) {
          b.write(_codabar[full[i]]);
          if (i < full.length - 1) b.write('0');
        }
        return BarcodeResult(pattern: b.toString(), display: full, format: 'Codabar');

      default:
        throw ArgumentError('Unsupported format: $format');
    }
  }
}

class BarcodePainter extends CustomPainter {
  const BarcodePainter({required this.pattern, required this.color});
  final String pattern;
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()..color = color;
    final len = pattern.length;
    if (len == 0) return;
    final barW = size.width / len;
    int i = 0;
    while (i < len) {
      if (pattern[i] == '1') {
        int run = 1;
        while (i + run < len && pattern[i + run] == '1') {
          run++;
        }
        canvas.drawRect(Rect.fromLTWH(i * barW, 0, run * barW, size.height), paint);
        i += run;
      } else {
        i++;
      }
    }
  }

  @override
  bool shouldRepaint(covariant BarcodePainter old) => old.pattern != pattern || old.color != color;
}

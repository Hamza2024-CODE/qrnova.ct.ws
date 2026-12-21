import 'dart:io';
import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

/// Captures a widget wrapped in a [RepaintBoundary] as a high-resolution PNG
/// file and either saves it locally or shares it via the native share sheet.
class ExportHelper {
  static Future<String?> savePngFromBoundary(
    GlobalKey boundaryKey, {
    required String filePrefix,
    double pixelRatio = 3.0,
  }) async {
    final renderObj = boundaryKey.currentContext?.findRenderObject();
    if (renderObj is! RenderRepaintBoundary) return null;

    final image = await renderObj.toImage(pixelRatio: pixelRatio);
    final byteData = await image.toByteData(format: ui.ImageByteFormat.png);
    if (byteData == null) return null;

    final bytes = byteData.buffer.asUint8List();
    final safePrefix = filePrefix.replaceAll(RegExp(r'[^a-zA-Z0-9_-]'), '_');
    final dir = await getApplicationDocumentsDirectory();
    final fileName = '${safePrefix}_${DateTime.now().millisecondsSinceEpoch}.png';
    final file = File('${dir.path}/$fileName');
    await file.writeAsBytes(bytes, flush: true);
    return file.path;
  }

  static Future<bool> sharePngFromBoundary(
    GlobalKey boundaryKey, {
    required String filePrefix,
    String text = 'QRNova',
  }) async {
    final path = await savePngFromBoundary(boundaryKey, filePrefix: filePrefix);
    if (path == null) return false;
    await SharePlus.instance.share(
      ShareParams(
        files: [XFile(path, mimeType: 'image/png')],
        text: text,
      ),
    );
    return true;
  }
}

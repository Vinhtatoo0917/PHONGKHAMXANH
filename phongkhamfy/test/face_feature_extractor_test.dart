import 'dart:math' as math;
import 'dart:typed_data';
import 'package:flutter_test/flutter_test.dart';
import 'package:phongkhamfy/widgets/face_scan_screen.dart';

void main() {
  group('FaceFeatureExtractor', () {
    test('normalize returns unit L2 norm vector', () {
      final norm = FaceFeatureExtractor.normalize([3.0, 4.0]);
      expect(norm.length, 2);
      expect(norm[0], closeTo(0.6, 0.0001));
      expect(norm[1], closeTo(0.8, 0.0001));
    });

    test('cosineSimilarity distinguishes matching vs mismatched face vectors', () {
      final ref = FaceFeatureExtractor.normalize([
        0.5, 0.1, -0.5, 0.1, 0.0, 0.4, 0.0, 0.8,
        -0.3, 0.75, 0.3, 0.75, -0.4, 0.3, 0.4, 0.3,
      ]);
      final samePerson = FaceFeatureExtractor.normalize([
        0.51, 0.09, -0.49, 0.11, 0.01, 0.39, 0.01, 0.79,
        -0.29, 0.76, 0.31, 0.74, -0.39, 0.31, 0.39, 0.31,
      ]);
      final otherPerson = FaceFeatureExtractor.normalize([
        -0.5, -0.4, 0.5, -0.4, 0.3, -0.1, -0.2, -0.5,
        0.4, -0.6, -0.4, -0.6, 0.2, -0.3, -0.2, -0.3,
      ]);

      expect(FaceFeatureExtractor.cosineSimilarity(ref, samePerson), greaterThan(0.98));
      expect(FaceFeatureExtractor.cosineSimilarity(ref, otherPerson), lessThan(0.50));
    });

    test('computeAppearanceDescriptor separates same person (brighter) vs different person', () {
      Float64List makeFaceA({double gain = 1.0, double bias = 0.0}) {
        final g = Float64List(32 * 32);
        for (var y = 0; y < 32; y++) {
          for (var x = 0; x < 32; x++) {
            final v = 130.0 +
                30.0 * math.sin(x * 0.35) +
                25.0 * math.cos(y * 0.42) +
                ((y >= 8 && y <= 11 && ((x >= 6 && x <= 11) || (x >= 20 && x <= 25)))
                    ? -65.0
                    : 0.0) +
                ((y >= 22 && y <= 25 && x >= 11 && x <= 20) ? -45.0 : 0.0);
            g[y * 32 + x] = (v * gain + bias).clamp(0.0, 255.0);
          }
        }
        return g;
      }

      Float64List makeFaceB() {
        final g = Float64List(32 * 32);
        for (var y = 0; y < 32; y++) {
          for (var x = 0; x < 32; x++) {
            final v = 145.0 +
                28.0 * math.cos(x * 0.52 + 1.2) -
                22.0 * math.sin(y * 0.31) +
                ((y >= 10 && y <= 14 && ((x >= 4 && x <= 12) || (x >= 19 && x <= 27)))
                    ? -55.0
                    : 0.0) +
                ((y >= 24 && y <= 29 && x >= 8 && x <= 23) ? -70.0 : 0.0);
            g[y * 32 + x] = v.clamp(0.0, 255.0);
          }
        }
        return g;
      }

      final descA1 = FaceFeatureExtractor.computeAppearanceDescriptor(
        grayGrid32: makeFaceA(),
      );
      final descA2 = FaceFeatureExtractor.computeAppearanceDescriptor(
        grayGrid32: makeFaceA(gain: 1.25, bias: 25.0),
      );
      final descB = FaceFeatureExtractor.computeAppearanceDescriptor(
        grayGrid32: makeFaceB(),
      );

      expect(descA1.length, 192);
      final sameSim = FaceFeatureExtractor.cosineSimilarity(descA1, descA2);
      final diffSim = FaceFeatureExtractor.cosineSimilarity(descA1, descB);
      expect(sameSim, greaterThan(0.85));
      expect(diffSim, lessThan(0.55));
    });
  });
}

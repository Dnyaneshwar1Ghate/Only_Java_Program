package All_Top_Java_Programs;

public class FirstChaar {

	public static void main(String[] args) {

		String str = "dnyaneshwar";

		char found = '\0';

		for (int i = 0; i < str.length(); i++) {
			for (int j = i + 1; j < str.length(); j++) {

				if (str.charAt(i) == str.charAt(j)) {
					found = str.charAt(i);
					break;
				}
				if (found != '\0') {
					break;
				}

			}

		}
		if (found != '\0') {
			System.out.println("found :-" + found);
		} else {
			System.out.println("not found");
		}

	}

}

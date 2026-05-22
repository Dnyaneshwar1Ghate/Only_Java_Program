package All_Top_Java_Programs;

public class Rev {

	public static void main(String[] args) {

		String str = "Dnyaneshwar ghate";
		String rev = "";
		String sp[] = str.split(" ");
		for (int i = 0; i < sp.length; i++) {
			String temp = sp[i];
			String intRev = "";
			for (int j = temp.length() - 1; j >= 0; j--) {
				intRev = intRev + temp.charAt(j);
			}
				rev=rev+" "+intRev;
			

		}
		System.out.println(rev);

	}
}
